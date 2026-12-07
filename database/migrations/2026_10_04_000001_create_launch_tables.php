<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 301 redirects from old-website addresses (e.g. /product-details.php?id=12 → /products/humic-acid).
        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path', 255)->unique();
            $table->string('to_url', 500);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();
            $table->timestamps();
        });

        // Addresses that returned "not found", so old links can be redirected.
        Schema::create('missing_paths', function (Blueprint $table) {
            $table->id();
            $table->string('path', 255)->unique();
            $table->string('referrer', 255)->nullable();
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('missing_paths');
        Schema::dropIfExists('redirects');
    }
};
