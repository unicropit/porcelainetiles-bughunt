<?php

use App\Models\Page;
use Database\Seeders\BlogSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The market is India: the starter About page no longer talks about exports and makes no claims
 * (laboratory, certificates) the owner hasn't confirmed. Replaced only if nobody has edited it.
 */
return new class extends Migration
{
    private const ORIGINAL = 'c08d3294d6968eb5a3898ae558ae52ff';

    public function up(): void
    {
        $page = Page::where('slug', 'about')->first();
        if ($page && BlogSeeder::fingerprint((string) $page->getRawOriginal('body')) === self::ORIGINAL) {
            $about = PageSeeder::pages()['about'];
            $page->update(['body' => $about['body'], 'meta_description' => $about['meta_description']]);
        }
    }

    public function down(): void
    {
        // Content change only.
    }
};
