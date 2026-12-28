<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReceiptSetting extends Model
{
    protected $table = 'receipt_settings';

    protected $fillable = [
        'default_rider_id',
        'delivery_otp_enabled',
        'free_delivery_above',
        'google_rating',
        'google_reviews_count',
        'google_reviews_url',
        'referral_enabled',
        'referral_points',
        'login_phone_enabled',
        'login_email_enabled',
        'login_google_enabled',
        'mail_host',
        'mail_port',
        'mail_username',
        'mail_password',
        'mail_from_address',
        'mail_from_name',
        'dine_in_enabled',
        'takeaway_enabled',
        'auto_reject_minutes',
        'outlet_latitude',
        'outlet_longitude',
        'shop_upi_id',
        'shop_upi_name',
        'outlet_name',
        'outlet_address',
        'outlet_phone',
        'gst_number',
        'footer_message',
        'whatsapp_gateway_url',
        'whatsapp_gateway_image_url',
        'whatsapp_gateway_token',
        'whatsapp_gateway_payload_template',
        'google_maps_api_key',
        'delivery_base_km',
        'delivery_base_fee',
        'delivery_extra_fee_per_km',
        'delivery_max_distance',
        'delivery_fallback_fee',
        'order_edit_minutes',
        'delivery_enabled',
        'delivery_hours_enabled',
        'delivery_start_time',
        'delivery_end_time',
        'delivery_off_message',
        'loyalty_enabled',
        'loyalty_earn_per_100',
        'loyalty_point_value',
        'loyalty_min_redeem',
        'loyalty_max_redeem_percent',
        'razorpay_enabled',
        'razorpay_key_id',
        'razorpay_key_secret',
        'razorpay_webhook_secret',
        'gst_enabled',
        'gst_rate',
        'gst_mode',
    ];

    // Payment secrets are encrypted in the database and never sent anywhere
    protected $hidden = ['razorpay_key_secret', 'razorpay_webhook_secret', 'mail_password'];

    protected $casts = [
        'razorpay_enabled'        => 'boolean',
        'gst_enabled'             => 'boolean',
        'gst_rate'                => 'float',
        'razorpay_key_secret'     => 'encrypted',
        'razorpay_webhook_secret' => 'encrypted',
        'mail_password'           => 'encrypted',
    ];

    /** Which login methods customers see on the website. */
    public static function loginOptions(): array
    {
        $s = static::getSettings();
        return [
            'phone'  => (bool) ($s->login_phone_enabled ?? true),
            'email'  => (bool) ($s->login_email_enabled ?? true),
            'google' => (bool) ($s->login_google_enabled ?? true) && filled(config('services.google.client_id')),
        ];
    }

    /**
     * Helper to get the single configuration settings instance.
     */
    public static function getSettings(): self
    {
        $settings = self::first();
        if (! $settings) {
            $settings = self::create([
                'outlet_name'    => 'SWAD E PUNJAB',
                'outlet_address' => '123, Food Street, Near Circle',
                'outlet_phone'   => '+91 98765 43210',
                'gst_number'     => null,
                'footer_message' => 'Swad E Punjab Taste of Tradition',
                'delivery_max_distance' => 20,
            ]);
        }
        return $settings;
    }

    /**
     * Is home delivery available right now? (Admin → Store & Receipt Config)
     * Supports overnight hours, e.g. 6:00 PM → 2:00 AM.
     */
    public static function deliveryStatus(): array
    {
        $s = static::getSettings();
        $fmt = fn ($t) => $t ? \Carbon\Carbon::createFromFormat('H:i:s', strlen($t) === 5 ? $t . ':00' : $t)->format('h:i A') : null;
        $start = $s->delivery_start_time;
        $end = $s->delivery_end_time;
        $hoursText = ($s->delivery_hours_enabled && $start && $end) ? $fmt($start) . ' – ' . $fmt($end) : null;

        $available = (bool) ($s->delivery_enabled ?? true);
        $reason = null;

        if (! $available) {
            $reason = 'off';
        } elseif ($hoursText) {
            $now = now()->format('H:i:s');
            $startN = strlen($start) === 5 ? $start . ':00' : $start;
            $endN = strlen($end) === 5 ? $end . ':00' : $end;
            $inside = $startN <= $endN
                ? ($now >= $startN && $now <= $endN)
                : ($now >= $startN || $now <= $endN); // overnight
            if (! $inside) {
                $available = false;
                $reason = 'outside_hours';
            }
        }

        // Which services the website offers (Admin → Store & Receipt Config → Services on the website)
        $dineIn = (bool) ($s->dine_in_enabled ?? false);
        $takeaway = (bool) ($s->takeaway_enabled ?? false);
        $others = implode(' or ', array_filter([$takeaway ? 'Take Away' : null, $dineIn ? 'Dine In' : null]));

        $message = null;
        if (! $available) {
            $message = $s->delivery_off_message ?: (($reason === 'outside_hours'
                ? "Delivery is available only {$hoursText}."
                : 'Home delivery is not available right now.') . ($others ? " You can still order {$others}." : ''));
        }

        return [
            'available' => $available,
            'reason'    => $reason,
            'hours'     => $hoursText,
            'message'   => $message,
            // delivery: show the button (ON in admin); it may still be greyed outside delivery hours
            'services'  => ['delivery' => (bool) ($s->delivery_enabled ?? true), 'dine_in' => $dineIn, 'takeaway' => $takeaway],
            'free_above' => (float) ($s->free_delivery_above ?? 0) > 0 ? (float) $s->free_delivery_above : null,
        ];
    }
}
