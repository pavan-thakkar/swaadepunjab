<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Admin chooses which services the website offers. Default: only Delivery (Dine In / Take Away off until switched on). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipt_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('receipt_settings', 'dine_in_enabled')) $table->boolean('dine_in_enabled')->default(false);
            if (! Schema::hasColumn('receipt_settings', 'takeaway_enabled')) $table->boolean('takeaway_enabled')->default(false);
        });
    }

    public function down(): void
    {
        foreach (['dine_in_enabled', 'takeaway_enabled'] as $c) {
            if (Schema::hasColumn('receipt_settings', $c)) Schema::table('receipt_settings', fn (Blueprint $t) => $t->dropColumn($c));
        }
    }
};
