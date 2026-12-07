<?php

use App\Models\Category;
use Database\Seeders\CitySeeder;
use Illuminate\Database\Migrations\Migration;

/** Starter cities and templates on an existing site (fresh installs get them from DatabaseSeeder). */
return new class extends Migration
{
    public function up(): void
    {
        if (Category::exists()) {
            (new CitySeeder)->run();
        }
    }

    public function down(): void
    {
        // Data only.
    }
};
