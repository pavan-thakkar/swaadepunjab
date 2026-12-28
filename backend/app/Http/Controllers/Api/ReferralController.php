<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Referral;
use App\Support\CustomerToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReferralController extends Controller
{
    /** Logged-in customer's own referral link + how many friends joined. */
    public function mine(Request $request): JsonResponse
    {
        $cfg = Referral::settings();
        if (! $cfg['enabled']) {
            return response()->json(['enabled' => false]);
        }
        $phone = CustomerToken::phoneFor(CustomerToken::fromRequest($request));
        if (! $phone) {
            return response()->json(['enabled' => true, 'needs_phone' => true, 'points' => $cfg['points']]);
        }
        $code = Referral::codeFor($phone);
        $front = rtrim((string) (config('app.frontend_url') ?: env('FRONTEND_URL') ?: 'https://swaadepunjab.com'), '/');
        return response()->json([
            'enabled' => true,
            'points'  => $cfg['points'],
            'code'    => $code,
            'link'    => $front . '/?ref=' . $code,
            'joined'  => DB::table('referral_uses')->where('referrer_phone', $phone)->where('status', 'rewarded')->count(),
            'pending' => DB::table('referral_uses')->where('referrer_phone', $phone)->where('status', 'pending')->count(),
        ]);
    }

    /** Is a code valid? (shown to the friend: "You'll get 50 points on your first order") */
    public function check(string $code): JsonResponse
    {
        $cfg = Referral::settings();
        $ok = $cfg['enabled'] && Referral::phoneForCode($code) !== null;
        return response()->json(['valid' => $ok, 'points' => $ok ? $cfg['points'] : 0]);
    }
}
