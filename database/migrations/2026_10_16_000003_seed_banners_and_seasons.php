<?php

use App\Models\Category;
use Database\Seeders\MarketingSeeder;
use Illuminate\Database\Migrations\Migration;

/** Starter home slides and the season calendar on an existing site (fresh installs: DatabaseSeeder). */
return new class extends Migration
{
    public function up(): void
    {
        if (Category::exists()) {
            (new MarketingSeeder)->run();
        }
    }

    public function down(): void
    {
        // Data only.
    }
};
