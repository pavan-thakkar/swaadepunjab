<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use App\Models\Order;
use Carbon\Carbon;

class AuthController extends Controller
{
    /**
     * Send OTP to email or phone number.
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $request->validate([
            'identifier' => 'required|string|max:100',
        ]);

        $identifier = trim($request->identifier);
        $isEmail = (bool) filter_var($identifier, FILTER_VALIDATE_EMAIL);
        $debug = (bool) config('services.otp_debug');
        $options = \App\Models\ReceiptSetting::loginOptions();

        if ($isEmail) {
            $identifier = strtolower($identifier);
            if (! $options['email']) {
                return response()->json(['status' => 'error', 'message' => 'Email login is switched off. Please use another option.'], 422);
            }
            if (! $debug && ! \App\Services\OtpMail::configured()) {
                Log::warning('Email OTP requested but no email account is set up (Admin → Store & Receipt Config → Customer Login).');
                return response()->json(['status' => 'error', 'message' => 'Email login is not ready yet. Please use your mobile number or Google.'], 503);
            }
        } elseif (! $debug) {
            // Mobile numbers get their SMS through Firebase on the website, not from here
            return response()->json(['status' => 'error', 'message' => 'Please enter a valid email address.'], 422);
        }

        // One code every 30 seconds per address
        $cooldownKey = 'otp_cooldown:' . sha1($identifier);
        if (\Illuminate\Support\Facades\Cache::has($cooldownKey)) {
            return response()->json(['status' => 'error', 'message' => 'Please wait 30 seconds before asking for a new code.'], 429);
        }

        // Abuse / bill protection
        $limiter = \Illuminate\Support\Facades\RateLimiter::class;
        $perAddress = 'otp_hour:' . sha1($identifier);
        $perVisitor = 'otp_ip_hour:' . sha1((string) $request->ip());
        if ($limiter::tooManyAttempts($perAddress, 3)) {
            return response()->json(['status' => 'error', 'message' => 'Too many codes for this address. Please try again after an hour, or log in with Google.'], 429);
        }
        if ($limiter::tooManyAttempts($perVisitor, 15)) {
            return response()->json(['status' => 'error', 'message' => 'Too many tries from this device. Please try again later.'], 429);
        }
        $dayKey = 'otp_mail_day:' . now()->format('Y-m-d');
        \Illuminate\Support\Facades\Cache::add($dayKey, 0, now()->endOfDay());
        if ($isEmail && (int) \Illuminate\Support\Facades\Cache::get($dayKey, 0) >= 400) {
            Log::warning('Email OTP daily cap (400) reached — possible abuse.');
            return response()->json(['status' => 'error', 'message' => 'Email login is busy right now. Please log in with Google.'], 429);
        }

        // Generate a 6-digit OTP
        $code = (string) random_int(100000, 999999);
        $expiresAt = Carbon::now()->addMinutes(10);

        // Save or update OTP in the database
        DB::table('otp_verifications')->updateOrInsert(
            ['identifier' => $identifier],
            [
                'code' => $code,
                'expires_at' => $expiresAt,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ]
        );

        // Only write the code itself to the log on a local test setup
        if ($debug) {
            Log::info("Swaad E Punjab OTP for {$identifier}: {$code}");
        }

        if ($isEmail) {
            try {
                \App\Services\OtpMail::sendCode($identifier, $code);
            } catch (\Throwable $e) {
                Log::error("Failed to send login code email to {$identifier}: " . $e->getMessage());
                if (! $debug) {
                    DB::table('otp_verifications')->where('identifier', $identifier)->delete();
                    return response()->json(['status' => 'error', 'message' => 'We could not send the email right now. Please try again or use another login option.'], 502);
                }
            }
        }
        \Illuminate\Support\Facades\Cache::put($cooldownKey, 1, now()->addSeconds(30));
        $limiter::hit($perAddress, 3600);
        $limiter::hit($perVisitor, 3600);
        if ($isEmail) {
            \Illuminate\Support\Facades\Cache::increment($dayKey);
        }

        return response()->json([
            'status' => 'success',
            'message' => $isEmail ? 'Code sent to your email.' : 'Verification code sent successfully.',
            // Only for local testing: never show the code on the live site
            'otp' => config('services.otp_debug') ? $code : null,
        ]);
    }

    /** Which login options the website should show (switched in admin). */
    public function options(): JsonResponse
    {
        return response()->json(\App\Models\ReceiptSetting::loginOptions());
    }

    /**
     * Verify the sent OTP code.
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'identifier' => 'required|string|max:100',
            'code' => 'required|string|max:10',
        ]);

        $identifier = trim($request->identifier);
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $identifier = strtolower($identifier);
        }
        $code = trim($request->code);

        // Max 5 wrong tries per code, then it must be requested again
        $attemptKey = 'otp_attempts:' . sha1(strtolower($identifier));
        if (\Illuminate\Support\Facades\Cache::get($attemptKey, 0) >= 5) {
            DB::table('otp_verifications')->where('identifier', $identifier)->delete();
            \Illuminate\Support\Facades\Cache::forget($attemptKey);
            return response()->json([
                'status' => 'error',
                'message' => 'Too many wrong attempts. Please request a new code.'
            ], 429);
        }

        // Lookup verification code
        $verification = DB::table('otp_verifications')
            ->where('identifier', $identifier)
            ->where('code', $code)
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if (!$verification) {
            \Illuminate\Support\Facades\Cache::put($attemptKey, \Illuminate\Support\Facades\Cache::get($attemptKey, 0) + 1, now()->addMinutes(10));
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid or expired OTP verification code.'
            ], 422);
        }
        \Illuminate\Support\Facades\Cache::forget($attemptKey);

        // Clean up verification record
        DB::table('otp_verifications')->where('identifier', $identifier)->delete();

        // Attempt to find user's name from their latest order to make signup/login seamless
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL);
        $latestOrder = null;
        
        if ($isEmail) {
            $latestOrder = Order::where('customer_email', $identifier)->latest()->first();
        } else {
            $latestOrder = Order::where('customer_phone', $identifier)->latest()->first();
        }

        $customerName = $latestOrder ? $latestOrder->customer_name : 'Customer';

        return response()->json([
            'status' => 'success',
            'message' => 'OTP verified successfully.',
            'identifier' => $identifier,
            'name' => $customerName,
            'is_email' => $isEmail,
            'token' => \App\Support\CustomerToken::issue($isEmail ? null : $identifier, $isEmail ? $identifier : null),
        ]);
    }

    /**
     * Handle Google Sign-In verification.
     */
    public function googleLogin(Request $request): JsonResponse
    {
        $request->validate([
            'credential' => 'required|string',
        ]);

        if (! \App\Models\ReceiptSetting::loginOptions()['google'] && ! app()->environment('local')) {
            return response()->json(['status' => 'error', 'message' => 'Google login is switched off.'], 422);
        }
        $credential = $request->credential;

        // Verify ID Token via Google API
        try {
            $response = Http::get("https://oauth2.googleapis.com/tokeninfo", [
                'id_token' => $credential
            ]);

            if ($response->successful()) {
                $payload = $response->json();

                // Make sure the token was issued for OUR Google client
                $expectedClientId = config('services.google.client_id');
                if ($expectedClientId && ($payload['aud'] ?? null) !== $expectedClientId) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Google token was not issued for this app.'
                    ], 401);
                }
                if (($payload['email_verified'] ?? 'false') !== 'true' && ($payload['email_verified'] ?? false) !== true) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Google email is not verified.'
                    ], 401);
                }

                $email = $payload['email'] ?? null;
                $name = $payload['name'] ?? 'Google User';

                if (!$email) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Failed to retrieve email from Google Sign-In.'
                    ], 400);
                }

                // Look up latest order name
                $latestOrder = Order::where('customer_email', $email)->latest()->first();
                if ($latestOrder) {
                    $name = $latestOrder->customer_name;
                }

                return response()->json([
                    'status' => 'success',
                    'email' => $email,
                    'name' => $name,
                    'token' => \App\Support\CustomerToken::issue(null, $email),
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Google Login verification exception: " . $e->getMessage());
        }

        // Development/Offline Mock Mode fallback — LOCAL ONLY.
        // Never trust an unverified token on the live server.
        if (!app()->environment('local') || config('services.google.client_id')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to verify Google ID Token.'
            ], 422);
        }
        try {
            $parts = explode('.', $credential);
            if (count($parts) === 3) {
                $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
                if (isset($payload['email'])) {
                    $email = $payload['email'];
                    $name = $payload['name'] ?? 'Google User';
                    
                    // Look up latest order name
                    $latestOrder = Order::where('customer_email', $email)->latest()->first();
                    if ($latestOrder) {
                        $name = $latestOrder->customer_name;
                    }

                    return response()->json([
                        'status' => 'success',
                        'email' => $email,
                        'name' => $name,
                        'note' => 'verified_locally',
                        'token' => \App\Support\CustomerToken::issue(null, $email),
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error("Google Local fallback decoding error: " . $e->getMessage());
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Failed to verify Google ID Token.'
        ], 422);
    }

    /**
     * Handle Firebase Token verification.
     */
    public function firebaseLogin(Request $request): JsonResponse
    {
        $request->validate([
            'id_token' => 'required|string',
        ]);

        if (! \App\Models\ReceiptSetting::loginOptions()['phone']) {
            return response()->json(['status' => 'error', 'message' => 'Mobile login is switched off.'], 422);
        }
        $idToken = $request->id_token;
        $firebaseApiKey = env('FIREBASE_API_KEY', 'AIzaSyBSV_slCr9YUXMuZiXqyXeOHd8gFSU_5Sw');

        try {
            $response = Http::post("https://identitytoolkit.googleapis.com/v1/accounts:lookup?key={$firebaseApiKey}", [
                'idToken' => $idToken
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $user = $data['users'][0] ?? null;

                if ($user) {
                    $phoneNumber = $user['phoneNumber'] ?? null;
                    $email = $user['email'] ?? null;
                    $name = 'Customer';

                    // Look up latest order name for this phone/email to greet them
                    $latestOrder = null;
                    if ($phoneNumber) {
                        $cleanPhone = preg_replace('/^\+91/', '', $phoneNumber);
                        $cleanPhone2 = preg_replace('/^\+/', '', $phoneNumber);
                        $latestOrder = Order::where('customer_phone', $cleanPhone)
                            ->orWhere('customer_phone', $cleanPhone2)
                            ->orWhere('customer_phone', $phoneNumber)
                            ->latest()
                            ->first();
                    } elseif ($email) {
                        $latestOrder = Order::where('customer_email', $email)->latest()->first();
                    }

                    if ($latestOrder) {
                        $name = $latestOrder->customer_name;
                    }

                    return response()->json([
                        'status' => 'success',
                        'phone' => $phoneNumber,
                        'email' => $email,
                        'name' => $name,
                        'token' => \App\Support\CustomerToken::issue($phoneNumber, $email),
                    ]);
                }
            } else {
                Log::error("Firebase Token verify failed: " . $response->body());
            }
        } catch (\Exception $e) {
            Log::error("Firebase Token verify exception: " . $e->getMessage());
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Failed to verify Firebase ID Token.'
        ], 422);
    }
}

