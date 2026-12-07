<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Requirements v2.3, phases 1–2: two-factor sign-in for the team, an audit log,
 * single-entry customer sign-in (mobile or email), lead banner / business
 * inquiry leads and visitor location.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('description', 500);
            $table->json('meta')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->index();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
            $table->string('country_code', 2)->nullable()->after('pincode');
            $table->string('remember_token', 64)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('subscribed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
            $table->string('business_type', 60)->nullable()->after('company');
            $table->string('country_code', 2)->nullable()->after('pincode');
            $table->unsignedBigInteger('campaign_id')->nullable()->index();
            $table->json('details')->nullable();
            $table->unsignedTinyInteger('steps_completed')->default(0);
        });

        Schema::table('visitors', function (Blueprint $table) {
            $table->string('state', 100)->nullable()->after('country');
            $table->string('city', 100)->nullable()->after('state');
            $table->timestamp('anonymized_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('visitors', fn (Blueprint $table) => $table->dropColumn(['state', 'city', 'anonymized_at']));
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['campaign_id']);
            $table->dropColumn(['business_type', 'country_code', 'campaign_id', 'details', 'steps_completed']);
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['last_seen_at']);
            $table->dropColumn(['country_code', 'remember_token', 'verified_at', 'subscribed_at', 'unsubscribed_at', 'last_seen_at']);
        });
        Schema::dropIfExists('audit_logs');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']));
    }
};
