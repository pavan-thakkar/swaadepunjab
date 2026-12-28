<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Default delivery boy: new delivery orders are given to him automatically (can be changed per order). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('receipt_settings', 'default_rider_id')) {
            Schema::table('receipt_settings', fn (Blueprint $t) => $t->unsignedBigInteger('default_rider_id')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('receipt_settings', 'default_rider_id')) {
            Schema::table('receipt_settings', fn (Blueprint $t) => $t->dropColumn('default_rider_id'));
        }
    }
};
