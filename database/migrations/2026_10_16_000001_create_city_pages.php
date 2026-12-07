<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-city pages (requirements 22): a city master list and one text template per tile collection.
 * Pages such as /pgvt-tiles-supplier-in-ahmedabad are generated from the two; nothing is stored per page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('state', 100)->nullable();
            $table->string('country', 2)->default('IN');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false); // shown in the footer
            $table->boolean('noindex')->default(false);
            $table->json('nearby')->nullable();              // slugs of nearby cities / areas served
            $table->string('areas', 500)->nullable();        // localities served, comma separated
            $table->string('phone', 30)->nullable();
            $table->string('delivery_time', 60)->nullable();
            $table->text('intro')->nullable();
            $table->json('faqs')->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'is_featured']);
        });

        Schema::create('city_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('keyword', 80);                   // "PGVT Tiles"
            $table->string('slug', 80)->unique();            // "pgvt-tiles" → /pgvt-tiles-supplier-in-{city}
            $table->boolean('is_active')->default(true);
            $table->string('h1', 190)->nullable();           // "{keyword} Supplier in {city}"
            $table->string('meta_title', 190)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->json('intros')->nullable();              // 3+ variants with {city} {state} {keyword} {category}
            $table->json('bodies')->nullable();              // 3+ variants (HTML)
            $table->json('faqs')->nullable();                // templated FAQs
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('city_templates');
        Schema::dropIfExists('cities');
    }
};
