<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Product FAQs (question/answer pairs shown on the product page).
        Schema::table('products', function (Blueprint $table) {
            $table->json('faqs')->nullable()->after('dosage');
        });

        // Lead score, kept up to date from website activity and enquiries.
        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedTinyInteger('score')->default(0)->after('status')->index();
            $table->timestamp('score_updated_at')->nullable()->after('score');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->string('lost_reason')->nullable()->after('status');
        });

        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('due_at')->index();
            $table->string('channel', 20)->default('call');
            $table->string('note')->nullable();
            $table->timestamp('done_at')->nullable()->index();
            $table->string('outcome')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->string('token', 40)->unique(); // public link /quote/{token}
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->date('valid_until')->nullable();
            $table->string('customer_name');
            $table->string('customer_company')->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_email')->nullable();
            $table->string('customer_gst', 20)->nullable();
            $table->text('customer_address')->nullable();
            $table->text('terms')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('shipping', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('viewed_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamp('responded_at')->nullable();
            $table->string('response_note')->nullable();
            $table->timestamps();
        });

        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->string('pack', 60)->nullable();
            $table->string('hsn', 20)->nullable();
            $table->decimal('quantity', 12, 2)->default(1);
            $table->string('unit', 20)->nullable();
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('gst_percent', 5, 2)->default(0);
            $table->decimal('amount', 12, 2)->default(0); // before GST
            $table->unsignedInteger('sort')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
        Schema::dropIfExists('follow_ups');
        Schema::table('leads', fn (Blueprint $t) => $t->dropColumn('lost_reason'));
        Schema::table('customers', function (Blueprint $t) {
            $t->dropIndex(['score']);
            $t->dropColumn(['score', 'score_updated_at']);
        });
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('faqs'));
    }
};
