<?php

namespace App\Services;

use App\Models\ReceiptSetting;
use Illuminate\Support\Facades\Mail;

/**
 * Sends login codes by email using the email account saved in
 * Admin → Store & Receipt Config → Customer Login (falls back to MAIL_* in .env).
 */
class OtpMail
{
    /** Is there a real way to send email? */
    public static function configured(): bool
    {
        $s = ReceiptSetting::getSettings();
        if (filled($s->mail_host) && filled($s->mail_username) && filled($s->getRawOriginal('mail_password'))) {
            return true;
        }
        return ! in_array(config('mail.default'), ['log', 'array', null], true);
    }

    /** Build the mailer from saved settings. $override lets the "Send test email" button try typed values first. */
    protected static function mailer(array $override = []): array
    {
        $s = ReceiptSetting::getSettings();
        $host = $override['host'] ?? $s->mail_host;
        $user = $override['username'] ?? $s->mail_username;
        $pass = filled($override['password'] ?? null) ? $override['password'] : $s->mail_password;
        // Gmail shows app passwords as "abcd efgh ijkl mnop" — the spaces are not part of it
        $pass = is_string($pass) ? preg_replace('/\s+/', '', $pass) : $pass;
        $port = (int) ($override['port'] ?? $s->mail_port ?: 587);
        $from = ($override['from'] ?? $s->mail_from_address) ?: $user;
        $name = ($override['from_name'] ?? $s->mail_from_name) ?: ($s->outlet_name ?: 'Swaad E Punjab');

        if (filled($host) && filled($user) && filled($pass)) {
            config(['mail.mailers.admin_smtp' => [
                'transport' => 'smtp',
                'scheme'    => $port === 465 ? 'smtps' : 'smtp',
                'host'      => trim($host),
                'port'      => $port,
                'username'  => trim($user),
                'password'  => $pass,
                'timeout'   => 15,
            ]]);
            Mail::purge('admin_smtp');
            return ['admin_smtp', $from, $name];
        }

        return [config('mail.default'), config('mail.from.address'), config('mail.from.name')];
    }

    public static function sendCode(string $to, string $code): void
    {
        [$mailer, $from, $name] = self::mailer();
        $shop = e(ReceiptSetting::getSettings()->outlet_name ?: 'Swaad E Punjab');
        $html = '<div style="font-family:Arial,sans-serif;max-width:440px;margin:0 auto;padding:24px;background:#FFF8E7;border-radius:16px;color:#3b2a14">'
            . '<h2 style="margin:0 0 8px;color:#B45309">' . $shop . '</h2>'
            . '<p style="margin:0 0 16px">Your login code is:</p>'
            . '<div style="font-size:34px;font-weight:800;letter-spacing:10px;background:#fff;border:2px dashed #E9B949;border-radius:12px;padding:14px;text-align:center">' . e($code) . '</div>'
            . '<p style="margin:16px 0 0;font-size:13px;color:#7a6a55">The code works for 10 minutes. If you did not try to log in, you can ignore this email. Never share this code with anyone.</p>'
            . '</div>';

        Mail::mailer($mailer)->html($html, function ($m) use ($to, $from, $name, $code, $shop) {
            $m->to($to)->subject("{$code} is your " . html_entity_decode($shop) . ' login code');
            if ($from) {
                $m->from($from, $name);
            }
        });
    }

    /** @return array{0: bool, 1: string} */
    public static function test(string $to, array $override = []): array
    {
        try {
            [$mailer, $from, $name] = self::mailer($override);
            if (in_array($mailer, ['log', 'array', null], true)) {
                return [false, 'No email account is filled in yet (host, email and app password).'];
            }
            Mail::mailer($mailer)->html(
                '<p style="font-family:Arial,sans-serif">✅ Email is working. Customers will get their login codes from this address.</p>',
                function ($m) use ($to, $from, $name) {
                    $m->to($to)->subject('Test email — customer login codes');
                    if ($from) {
                        $m->from($from, $name);
                    }
                }
            );
            return [true, "Test email sent to {$to}. Check the inbox (and spam folder)."];
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $hint = str_contains($msg, '535') || stripos($msg, 'authentication') !== false || stripos($msg, 'Username and Password') !== false
                ? 'Email or app password is wrong. For Gmail you must use an App Password, not your normal password.'
                : (stripos($msg, 'Connection') !== false || stripos($msg, 'timed out') !== false
                    ? 'Could not reach the mail server. Check the server name and port (587 or 465).'
                    : 'Sending failed.');
            return [false, $hint . ' (' . \Illuminate\Support\Str::limit($msg, 160) . ')'];
        }
    }
}
