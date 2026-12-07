<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Products are named after their active ingredient (what buyers search for); the trade name is kept here.
        Schema::table('products', function (Blueprint $table) {
            $table->string('brand_name', 120)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('brand_name');
        });
    }
};
