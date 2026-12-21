<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Customer login switches (mobile OTP / email OTP / Google) + the email account used to send OTP mails. */
return new class extends Migration
{
    public function up(): void
    {
        $cols = [
            'login_phone_enabled'  => fn (Blueprint $t) => $t->boolean('login_phone_enabled')->default(true),
            'login_email_enabled'  => fn (Blueprint $t) => $t->boolean('login_email_enabled')->default(true),
            'login_google_enabled' => fn (Blueprint $t) => $t->boolean('login_google_enabled')->default(true),
            'mail_host'            => fn (Blueprint $t) => $t->string('mail_host')->nullable(),
            'mail_port'            => fn (Blueprint $t) => $t->unsignedInteger('mail_port')->nullable(),
            'mail_username'        => fn (Blueprint $t) => $t->string('mail_username')->nullable(),
            'mail_password'        => fn (Blueprint $t) => $t->text('mail_password')->nullable(),
            'mail_from_address'    => fn (Blueprint $t) => $t->string('mail_from_address')->nullable(),
            'mail_from_name'       => fn (Blueprint $t) => $t->string('mail_from_name')->nullable(),
        ];
        foreach ($cols as $name => $add) {
            if (! Schema::hasColumn('receipt_settings', $name)) {
                Schema::table('receipt_settings', fn (Blueprint $t) => $add($t));
            }
        }
    }

    public function down(): void
    {
        foreach (['login_phone_enabled', 'login_email_enabled', 'login_google_enabled', 'mail_host', 'mail_port', 'mail_username', 'mail_password', 'mail_from_address', 'mail_from_name'] as $c) {
            if (Schema::hasColumn('receipt_settings', $c)) {
                Schema::table('receipt_settings', fn (Blueprint $t) => $t->dropColumn($c));
            }
        }
    }
};
