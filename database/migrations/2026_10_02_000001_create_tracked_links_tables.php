<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracked_links', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            // Personal link (customer set) or campaign link (no customer).
            $table->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('target_path', 500);
            $table->string('label');
            $table->string('channel', 20)->index();
            $table->string('note')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('opens_count')->default(0);
            $table->timestamp('first_opened_at')->nullable();
            $table->timestamp('last_opened_at')->nullable();
            $table->timestamps();
        });

        Schema::create('link_opens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracked_link_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visitor_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('new_device')->default(false);
            $table->boolean('expired')->default(false);
            $table->string('device', 20)->nullable();
            $table->string('browser', 40)->nullable();
            $table->string('os', 40)->nullable();
            $table->timestamp('opened_at')->index();
        });

        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('tracked_link_id')->nullable()->after('lead_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tracked_link_id');
        });
        Schema::dropIfExists('link_opens');
        Schema::dropIfExists('tracked_links');
    }
};
