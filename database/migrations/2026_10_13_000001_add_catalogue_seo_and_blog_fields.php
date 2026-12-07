<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Requirements v2.3, phase 3: product videos and pinning, SEO panel fields on every content type
 * (20.12), blog authors, revisions and post blocks (21), hero banners (3.4) and the numbers the
 * recommendation engine keeps per product (18.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        $seo = function (Blueprint $table) {
            $table->string('focus_keyword', 120)->nullable();
            $table->string('canonical_url', 500)->nullable();
            $table->boolean('noindex')->default(false);
            $table->string('og_image')->nullable();
        };

        Schema::table('products', function (Blueprint $table) use ($seo) {
            $seo($table);
            $table->string('video_url', 500)->nullable();
            $table->unsignedSmallInteger('pin_position')->nullable()->index(); // admin pin on shop / home (1 = first)
            $table->boolean('exclude_from_recommendations')->default(false);
            $table->unsignedInteger('inquiries_30d')->default(0);
            $table->unsignedInteger('views_7d')->default(0);
            $table->unsignedInteger('views_30d')->default(0);
            $table->float('trend_score')->default(0);
            $table->float('rec_score')->default(0)->index();
            $table->json('rec_reasons')->nullable();
        });

        Schema::table('categories', function (Blueprint $table) use ($seo) {
            $seo($table);
            $table->string('intro', 600)->nullable();
        });

        Schema::table('pages', function (Blueprint $table) use ($seo) {
            $seo($table);
            $table->string('whatsapp_message', 200)->nullable();
        });

        Schema::create('blog_authors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 150)->unique();
            $table->string('role', 150)->nullable();
            $table->text('bio')->nullable();
            $table->string('credentials', 300)->nullable();
            $table->string('photo')->nullable();
            $table->timestamps();
        });

        Schema::table('blog_posts', function (Blueprint $table) use ($seo) {
            $seo($table);
            $table->foreignId('blog_author_id')->nullable()->after('blog_category_id')->constrained()->nullOnDelete();
            $table->json('key_takeaways')->nullable();
            $table->json('faqs')->nullable();
            $table->json('related_product_ids')->nullable();
            $table->json('sidebar_blocks')->nullable();
            $table->json('form_positions')->nullable();
            $table->string('whatsapp_message', 200)->nullable();
        });

        Schema::table('blog_categories', function (Blueprint $table) use ($seo) {
            $seo($table);
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete(); // products shown with posts in this category
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->string('intro', 600)->nullable();
        });

        Schema::create('blog_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->longText('body')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('campaign_id')->nullable()->index(); // null = default banner
            $table->string('eyebrow', 80)->nullable();
            $table->string('headline', 160);
            $table->string('text', 400)->nullable();
            $table->string('offer', 120)->nullable();
            $table->string('cta_label', 40)->nullable();
            $table->string('cta_url', 500)->nullable();
            $table->string('cta2_label', 40)->nullable();
            $table->string('cta2_url', 500)->nullable();
            $table->string('image_desktop')->nullable();
            $table->string('image_mobile')->nullable();
            $table->string('image_alt', 190)->nullable();
            $table->string('video_url', 500)->nullable();
            $table->json('product_ids')->nullable();
            $table->string('theme', 10)->default('dark');
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('broken_links', function (Blueprint $table) {
            $table->id();
            $table->string('source_type', 60);
            $table->unsignedBigInteger('source_id');
            $table->string('source_label', 190);
            $table->string('url', 500);
            $table->unsignedSmallInteger('status')->nullable();
            $table->timestamp('checked_at');
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('broken_links');
        Schema::dropIfExists('banners');
        Schema::dropIfExists('blog_revisions');
        Schema::table('blog_categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['focus_keyword', 'canonical_url', 'noindex', 'og_image', 'meta_title', 'meta_description', 'intro']);
        });
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('blog_author_id');
            $table->dropColumn(['focus_keyword', 'canonical_url', 'noindex', 'og_image', 'key_takeaways', 'faqs', 'related_product_ids', 'sidebar_blocks', 'form_positions', 'whatsapp_message']);
        });
        Schema::dropIfExists('blog_authors');
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn(['focus_keyword', 'canonical_url', 'noindex', 'og_image', 'whatsapp_message']));
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn(['focus_keyword', 'canonical_url', 'noindex', 'og_image', 'intro']));
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['pin_position']);
            $table->dropIndex(['rec_score']);
            $table->dropColumn(['focus_keyword', 'canonical_url', 'noindex', 'og_image', 'video_url', 'pin_position', 'exclude_from_recommendations', 'inquiries_30d', 'views_7d', 'views_30d', 'trend_score', 'rec_score', 'rec_reasons']);
        });
    }
};
