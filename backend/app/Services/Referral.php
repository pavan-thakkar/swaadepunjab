<?php

namespace App\Services;

use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\ReceiptSetting;
use App\Support\CustomerToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Refer a friend: a customer shares their link; when the friend's FIRST order is delivered,
 * both get the points set in Admin → Store & Receipt Config → Refer a friend.
 */
class Referral
{
    public static function settings(): array
    {
        $s = ReceiptSetting::getSettings();
        $loyaltyOn = (bool) ($s->loyalty_enabled ?? false);
        return [
            'enabled' => $loyaltyOn && (bool) ($s->referral_enabled ?? false),
            'points'  => max(0, (int) ($s->referral_points ?? 50)),
        ];
    }

    /** This customer's code (made on first use). */
    public static function codeFor(string $phone): string
    {
        $phone = CustomerToken::last10($phone);
        $row = DB::table('referral_codes')->where('phone', $phone)->first();
        if ($row) {
            return $row->code;
        }
        for ($i = 0; $i < 10; $i++) {
            $code = 'SP' . strtoupper(Str::random(5));
            $code = strtr($code, ['0' => 'X', 'O' => 'Y', '1' => 'Z', 'I' => 'W', 'L' => 'K']); // no look-alike letters
            if (! DB::table('referral_codes')->where('code', $code)->exists()) {
                DB::table('referral_codes')->insert(['phone' => $phone, 'code' => $code, 'created_at' => now(), 'updated_at' => now()]);
                return $code;
            }
        }
        throw new \RuntimeException('Could not create a referral code');
    }

    public static function phoneForCode(?string $code): ?string
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') return null;
        return DB::table('referral_codes')->where('code', $code)->value('phone');
    }

    /** Is this phone a NEW customer (no earlier real orders)? */
    public static function isNewCustomer(string $phone, ?int $exceptOrderId = null): bool
    {
        return ! Order::where('customer_phone', 'like', '%' . $phone)
            ->whereNotIn('status', ['cancelled', 'awaiting_payment'])
            ->when($exceptOrderId, fn ($q) => $q->where('id', '!=', $exceptOrderId))
            ->exists();
    }

    /** Called right after a website order is created. Silently ignores anything that doesn't qualify. */
    public static function attach(Order $order, ?string $code): void
    {
        try {
            $cfg = self::settings();
            $friend = CustomerToken::last10($order->customer_phone);
            $referrer = self::phoneForCode($code);
            if (! $cfg['enabled'] || ! $friend || ! $referrer || $referrer === $friend) return;
            if (! self::isNewCustomer($friend, $order->id)) return;
            if (DB::table('referral_uses')->where('referred_phone', $friend)->exists()) return;

            DB::table('referral_uses')->insert([
                'referrer_phone' => $referrer,
                'referred_phone' => $friend,
                'code'           => strtoupper(trim((string) $code)),
                'order_id'       => $order->id,
                'status'         => 'pending',
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Referral attach failed: ' . $e->getMessage());
        }
    }

    /** Called when an order's status changes (from Loyalty::onStatusChanged). */
    public static function onStatusChanged(Order $order): void
    {
        $use = DB::table('referral_uses')->where('order_id', $order->id)->first();
        if (! $use) return;

        if ($order->status === 'cancelled' && $use->status === 'pending') {
            // Friend can still use the link on their next order
            DB::table('referral_uses')->where('id', $use->id)->delete();
            return;
        }

        if ($order->status === 'delivered' && $use->status === 'pending') {
            $points = self::settings()['points'];
            DB::transaction(function () use ($use, $order, $points) {
                $updated = DB::table('referral_uses')->where('id', $use->id)->where('status', 'pending')
                    ->update(['status' => 'rewarded', 'rewarded_at' => now(), 'updated_at' => now()]);
                if (! $updated || $points <= 0) return;
                LoyaltyTransaction::create([
                    'phone' => $use->referrer_phone, 'order_id' => $order->id, 'points' => $points, 'type' => 'referral',
                    'note'  => 'Friend joined with your link (order ' . $order->order_number . ')',
                ]);
                LoyaltyTransaction::create([
                    'phone' => $use->referred_phone, 'order_id' => $order->id, 'points' => $points, 'type' => 'referral',
                    'note'  => 'Welcome bonus — invited by a friend',
                ]);
            });
        }
    }
}
