<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Why a form was filed under Spam (shown to admins so false positives can be spotted).
        Schema::table('leads', function (Blueprint $table) {
            $table->string('spam_reason', 120)->nullable()->after('status');
        });
        // Last sign-in place of each admin user (hashed), for "new sign-in" alerts.
        Schema::table('users', function (Blueprint $table) {
            $table->string('last_login_ip_hash', 64)->nullable()->after('last_login_at');
        });
    }

    public function down(): void
    {
        Schema::table('leads', fn (Blueprint $table) => $table->dropColumn('spam_reason'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('last_login_ip_hash'));
    }
};
