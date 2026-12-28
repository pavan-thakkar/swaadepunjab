<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Website improvements:
 * free-delivery amount, Google rating badge, refer-a-friend settings (Store & Receipt Config),
 * "show in cart" for coupons, Jain / Spicy tags for dishes, referral tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        $settings = [
            'free_delivery_above'  => fn (Blueprint $t) => $t->decimal('free_delivery_above', 8, 2)->nullable(),
            'google_rating'        => fn (Blueprint $t) => $t->decimal('google_rating', 2, 1)->nullable(),
            'google_reviews_count' => fn (Blueprint $t) => $t->unsignedInteger('google_reviews_count')->nullable(),
            'google_reviews_url'   => fn (Blueprint $t) => $t->string('google_reviews_url', 500)->nullable(),
            'referral_enabled'     => fn (Blueprint $t) => $t->boolean('referral_enabled')->default(false),
            'referral_points'      => fn (Blueprint $t) => $t->unsignedInteger('referral_points')->default(50),
        ];
        foreach ($settings as $col => $add) {
            if (! Schema::hasColumn('receipt_settings', $col)) {
                Schema::table('receipt_settings', fn (Blueprint $t) => $add($t));
            }
        }

        if (Schema::hasTable('coupons') && ! Schema::hasColumn('coupons', 'show_in_cart')) {
            Schema::table('coupons', fn (Blueprint $t) => $t->boolean('show_in_cart')->default(false));
        }

        foreach (['is_jain', 'is_spicy'] as $col) {
            if (! Schema::hasColumn('menu_items', $col)) {
                Schema::table('menu_items', fn (Blueprint $t) => $t->boolean($col)->default(false));
            }
        }

        if (! Schema::hasTable('referral_codes')) {
            Schema::create('referral_codes', function (Blueprint $t) {
                $t->id();
                $t->string('phone', 20)->unique();   // last 10 digits
                $t->string('code', 12)->unique();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('referral_uses')) {
            Schema::create('referral_uses', function (Blueprint $t) {
                $t->id();
                $t->string('referrer_phone', 20)->index();
                $t->string('referred_phone', 20)->unique(); // a friend can be referred only once
                $t->string('code', 12);
                $t->unsignedBigInteger('order_id')->nullable()->index();
                $t->string('status', 20)->default('pending'); // pending | rewarded | cancelled
                $t->timestamp('rewarded_at')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_uses');
        Schema::dropIfExists('referral_codes');
        foreach (['is_jain', 'is_spicy'] as $col) {
            if (Schema::hasColumn('menu_items', $col)) Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn($col));
        }
        if (Schema::hasColumn('coupons', 'show_in_cart')) Schema::table('coupons', fn (Blueprint $t) => $t->dropColumn('show_in_cart'));
        foreach (['free_delivery_above', 'google_rating', 'google_reviews_count', 'google_reviews_url', 'referral_enabled', 'referral_points'] as $col) {
            if (Schema::hasColumn('receipt_settings', $col)) Schema::table('receipt_settings', fn (Blueprint $t) => $t->dropColumn($col));
        }
    }
};
