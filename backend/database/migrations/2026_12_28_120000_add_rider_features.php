<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Delivery boys: delivery code (OTP) and live location; owner switch for the code. */
return new class extends Migration
{
    public function up(): void
    {
        $orders = [
            'delivery_otp' => fn (Blueprint $t) => $t->string('delivery_otp', 6)->nullable(),
            'rider_lat'    => fn (Blueprint $t) => $t->decimal('rider_lat', 10, 7)->nullable(),
            'rider_lng'    => fn (Blueprint $t) => $t->decimal('rider_lng', 10, 7)->nullable(),
            'rider_loc_at' => fn (Blueprint $t) => $t->timestamp('rider_loc_at')->nullable(),
        ];
        foreach ($orders as $col => $add) {
            if (! Schema::hasColumn('orders', $col)) Schema::table('orders', fn (Blueprint $t) => $add($t));
        }
        if (! Schema::hasColumn('receipt_settings', 'delivery_otp_enabled')) {
            Schema::table('receipt_settings', fn (Blueprint $t) => $t->boolean('delivery_otp_enabled')->default(true));
        }
    }

    public function down(): void
    {
        foreach (['delivery_otp', 'rider_lat', 'rider_lng', 'rider_loc_at'] as $col) {
            if (Schema::hasColumn('orders', $col)) Schema::table('orders', fn (Blueprint $t) => $t->dropColumn($col));
        }
        if (Schema::hasColumn('receipt_settings', 'delivery_otp_enabled')) {
            Schema::table('receipt_settings', fn (Blueprint $t) => $t->dropColumn('delivery_otp_enabled'));
        }
    }
};
