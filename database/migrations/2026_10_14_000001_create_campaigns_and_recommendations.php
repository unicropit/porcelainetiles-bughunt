<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campaign module (requirements 7) and the recommendation engine (18.2): season / festival
 * calendar, "people who viewed this also viewed" pairs and regional product statistics.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('priority')->default(10);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->json('countries')->nullable();   // ISO codes, empty = everywhere
            $table->json('states')->nullable();      // state / region names
            $table->json('cities')->nullable();
            $table->json('audience')->nullable();    // new | returning | customer | business
            $table->json('days')->nullable();        // 0 (Sun) … 6 (Sat), empty = every day
            $table->string('time_from', 5)->nullable(); // HH:MM, site time zone
            $table->string('time_to', 5)->nullable();
            $table->string('offer_text', 160)->nullable();
            $table->json('recommended_product_ids')->nullable(); // top 3–4 pushed to the top of recommendations
            $table->string('lead_banner_text', 160)->nullable();
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('leads')->default(0);
            $table->timestamps();
        });

        Schema::create('season_boosts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('starts_md', 5); // MM-DD
            $table->string('ends_md', 5);
            $table->json('regions')->nullable();      // states / countries; empty = all
            $table->json('category_ids')->nullable();
            $table->json('product_ids')->nullable();
            $table->float('boost')->default(20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_affinities', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('related_id')->constrained('products')->cascadeOnDelete();
            $table->float('score');
            $table->primary(['product_id', 'related_id']);
        });

        Schema::create('product_region_stats', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('region', 100);
            $table->unsignedInteger('views_30d')->default(0);
            $table->unsignedInteger('inquiries_30d')->default(0);
            $table->float('score')->default(0);
            $table->primary(['product_id', 'region']);
            $table->index(['region', 'score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_region_stats');
        Schema::dropIfExists('product_affinities');
        Schema::dropIfExists('season_boosts');
        Schema::dropIfExists('campaigns');
    }
};
