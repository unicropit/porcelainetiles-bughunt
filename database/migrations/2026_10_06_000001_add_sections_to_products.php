<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Long product page sections (hero, how it works, benefits, usage, downloads...), see App\Support\ProductSections.
        Schema::table('products', function (Blueprint $table) {
            $table->json('sections')->nullable()->after('faqs');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('sections');
        });
    }
};
