<?php

use Database\Seeders\BlogSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Blog upgrade (requirements 21): the six starter posts are replaced by the long versions (key
 * takeaways, FAQs, author, product cards) unless an admin has edited them. Posts now live at
 * /blog/{slug}; the old /{slug} addresses redirect with a 301 (PageController).
 */
return new class extends Migration
{
    public function up(): void
    {
        BlogSeeder::upgrade();
    }

    public function down(): void
    {
        // Content change only.
    }
};
