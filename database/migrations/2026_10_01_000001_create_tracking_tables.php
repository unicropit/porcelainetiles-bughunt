<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per browser (anonymous token in a first-party cookie).
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->unsignedInteger('visits_count')->default(0);
            $table->unsignedInteger('pageviews_count')->default(0);
            $table->string('first_referrer', 500)->nullable();
            $table->string('first_landing', 500)->nullable();
            $table->string('first_source', 100)->nullable();
            $table->string('device', 20)->nullable();
            $table->string('browser', 40)->nullable();
            $table->string('os', 40)->nullable();
            $table->string('country', 2)->nullable();
            $table->timestamps();
        });

        // A visit = activity with no gap longer than 30 minutes.
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at')->index();
            $table->timestamp('last_activity_at');
            $table->unsignedInteger('pageviews')->default(0);
            $table->string('landing_url', 500)->nullable();
            $table->string('referrer', 500)->nullable();
            $table->string('source', 100)->nullable();
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 150)->nullable();
            $table->string('utm_term', 150)->nullable();
            $table->string('utm_content', 150)->nullable();
            $table->string('device', 20)->nullable();
            $table->string('browser', 40)->nullable();
            $table->string('os', 40)->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->char('ref', 26)->unique();
            $table->foreignId('visitor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->string('path', 500)->nullable();
            $table->string('title')->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->string('value')->nullable();
            $table->unsignedInteger('duration')->nullable(); // seconds on page
            $table->unsignedTinyInteger('scroll')->nullable(); // max % scrolled
            $table->timestamp('created_at')->index();

            $table->index(['visitor_id', 'created_at']);
            $table->index(['type', 'created_at']);
            $table->index('product_id');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreignId('visitor_id')->nullable()->after('customer_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('visitor_id');
        });
        Schema::dropIfExists('events');
        Schema::dropIfExists('visits');
        Schema::dropIfExists('visitors');
    }
};
