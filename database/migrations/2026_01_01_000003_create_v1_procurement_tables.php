<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppmps', function (Blueprint $table) {
            $table->id();
            $table->string('ppmp_no', 60)->unique();
            $table->unsignedSmallInteger('fiscal_year');
            $table->foreignId('organizational_unit_id')->constrained('organizational_units')->restrictOnDelete();
            $table->foreignId('prepared_by_user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('revision_no')->default(1);
            $table->string('status', 40)->default('draft'); // draft, submitted, returned, validated, reviewed, approved, consolidated
            $table->decimal('total_estimated_budget', 15, 2)->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index(['fiscal_year', 'status']);
        });

        Schema::create('ppmp_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppmp_id')->constrained('ppmps')->cascadeOnDelete();
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->string('item_description');
            $table->string('unit_of_measure', 50);
            $table->unsignedInteger('quantity');
            $table->decimal('estimated_unit_cost', 15, 2);
            $table->decimal('estimated_total_cost', 15, 2);
            $table->string('procurement_mode', 100)->nullable();
            $table->unsignedInteger('q1_qty')->default(0);
            $table->unsignedInteger('q2_qty')->default(0);
            $table->unsignedInteger('q3_qty')->default(0);
            $table->unsignedInteger('q4_qty')->default(0);
            $table->boolean('is_included_in_app')->default(false);
            $table->timestamps();
        });

        Schema::create('ppmp_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppmp_id')->constrained('ppmps')->cascadeOnDelete();
            $table->unsignedInteger('revision_no')->default(1);
            $table->foreignId('reviewer_user_id')->constrained('users')->restrictOnDelete();
            $table->string('stage', 40); // checking_validation, review, approval
            $table->string('decision', 40); // returned, validated, reviewed, approved, rejected
            $table->text('remarks')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();
        });

        Schema::create('apps', function (Blueprint $table) {
            $table->id();
            $table->string('app_no', 60)->unique();
            $table->unsignedSmallInteger('fiscal_year');
            $table->string('app_type', 30)->default('final'); // indicative, final, supplemental
            $table->string('status', 40)->default('draft'); // draft, under_review, approved, published
            $table->decimal('total_estimated_budget', 15, 2)->default(0);
            $table->foreignId('consolidated_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index(['fiscal_year', 'app_type']);
        });

        Schema::create('app_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_id')->constrained('apps')->cascadeOnDelete();
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->string('item_description');
            $table->string('unit_of_measure', 50);
            $table->unsignedInteger('total_quantity');
            $table->decimal('estimated_unit_cost', 15, 2);
            $table->decimal('total_estimated_budget', 15, 2);
            $table->string('procurement_mode', 100)->nullable();
            $table->text('schedule_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('app_ppmp_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_id')->constrained('apps')->cascadeOnDelete();
            $table->foreignId('app_item_id')->constrained('app_items')->cascadeOnDelete();
            $table->foreignId('ppmp_item_id')->constrained('ppmp_items')->restrictOnDelete();
            $table->unsignedInteger('consolidated_quantity');
            $table->timestamps();
            $table->unique(['app_id', 'ppmp_item_id']);
            $table->index('ppmp_item_id');
        });

        Schema::create('procurement_requests', function (Blueprint $table) {
            $table->id();
            $table->string('pr_no', 60)->unique();
            $table->unsignedSmallInteger('fiscal_year');
            $table->foreignId('organizational_unit_id')->constrained('organizational_units')->restrictOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('ppmp_id')->constrained('ppmps')->restrictOnDelete();
            $table->foreignId('app_id')->constrained('apps')->restrictOnDelete();
            $table->text('purpose');
            $table->string('status', 40)->default('draft'); // draft, submitted, under_review, approved, bac_processing, po_issued, partially_delivered, completed, rejected
            $table->decimal('total_estimated_cost', 15, 2)->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['fiscal_year', 'status']);
        });

        Schema::create('procurement_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_request_id')->constrained('procurement_requests')->cascadeOnDelete();
            $table->foreignId('ppmp_item_id')->constrained('ppmp_items')->restrictOnDelete();
            $table->foreignId('app_item_id')->constrained('app_items')->restrictOnDelete();
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->string('item_description');
            $table->string('unit_of_measure', 50);
            $table->unsignedInteger('quantity_requested');
            $table->decimal('estimated_unit_cost', 15, 2);
            $table->decimal('estimated_total_cost', 15, 2);
            $table->timestamps();
        });

        Schema::create('procurement_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_request_id')->constrained('procurement_requests')->cascadeOnDelete();
            $table->string('status_from', 40)->nullable();
            $table->string('status_to', 40);
            $table->string('stage', 60); // pr_submitted, bac_review, philgeps_posted, bid_evaluation, noa_issued, po_issued, delivered, completed
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_no', 60)->unique();
            $table->foreignId('procurement_request_id')->constrained('procurement_requests')->restrictOnDelete();
            $table->string('supplier_name');
            $table->text('supplier_address')->nullable();
            $table->string('supplier_tin', 50)->nullable();
            $table->date('po_date');
            $table->string('delivery_terms', 150)->nullable();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->string('status', 40)->default('issued'); // issued, partially_delivered, fully_delivered, cancelled
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('procurement_request_item_id')->constrained('procurement_request_items')->restrictOnDelete();
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->string('item_description');
            $table->string('unit_of_measure', 50);
            $table->unsignedInteger('quantity_ordered');
            $table->decimal('unit_cost', 15, 2);
            $table->decimal('total_cost', 15, 2);
            $table->unsignedInteger('quantity_delivered')->default(0);
            $table->unsignedInteger('quantity_accepted')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('procurement_status_logs');
        Schema::dropIfExists('procurement_request_items');
        Schema::dropIfExists('procurement_requests');
        Schema::dropIfExists('app_ppmp_links');
        Schema::dropIfExists('app_items');
        Schema::dropIfExists('apps');
        Schema::dropIfExists('ppmp_reviews');
        Schema::dropIfExists('ppmp_items');
        Schema::dropIfExists('ppmps');
    }
};
