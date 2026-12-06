<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('delivery_no', 60)->unique();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->restrictOnDelete();
            $table->string('delivery_receipt_no', 100);
            $table->string('invoice_no', 100)->nullable();
            $table->date('delivery_date');
            $table->foreignId('received_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 40)->default('received_pending_inspection'); // received_pending_inspection, inspected, accepted, partially_accepted, rejected
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('delivery_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->constrained('purchase_order_items')->restrictOnDelete();
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->unsignedInteger('quantity_delivered');
            $table->unsignedInteger('quantity_accepted')->default(0);
            $table->unsignedInteger('quantity_rejected')->default(0);
            $table->text('rejection_reason')->nullable();
            $table->string('item_classification', 30)->default('consumable'); // consumable, semi_expendable, ppe
            $table->timestamps();
        });

        Schema::create('inspection_acceptance_reports', function (Blueprint $table) {
            $table->id();
            $table->string('iar_no', 60)->unique();
            $table->foreignId('delivery_id')->unique()->constrained('deliveries')->restrictOnDelete();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->restrictOnDelete();
            $table->date('inspection_date')->nullable();
            $table->foreignId('inspected_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('inspection_result', 30)->nullable(); // complete, partial, rejected
            $table->text('inspection_remarks')->nullable();
            $table->date('acceptance_date')->nullable();
            $table->foreignId('accepted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('status', 30)->default('draft'); // draft, inspected, accepted, rejected
            $table->timestamps();
        });

        Schema::create('inventory_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalog_item_id')->unique()->constrained('catalog_items')->restrictOnDelete();
            $table->unsignedInteger('quantity_on_hand')->default(0);
            $table->unsignedInteger('quantity_reserved')->default(0);
            $table->unsignedInteger('reorder_level')->default(0);
            $table->string('storage_location', 150)->nullable();
            $table->timestamp('last_updated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalog_item_id')->constrained('catalog_items')->restrictOnDelete();
            $table->string('movement_type', 40); // iar_receipt, issuance, return_to_stock, disposal_writeoff, adjustment
            $table->integer('quantity_change'); // positive for inflows, negative for outflows
            $table->unsignedInteger('balance_after');
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('performed_by_user_id')->constrained('users')->restrictOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['catalog_item_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('property_no', 80)->unique();
            $table->string('serial_no', 120)->nullable()->index();
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->foreignId('delivery_item_id')->nullable()->constrained('delivery_items')->nullOnDelete();
            $table->foreignId('iar_id')->nullable()->constrained('inspection_acceptance_reports')->nullOnDelete();
            $table->foreignId('purchase_order_item_id')->nullable()->constrained('purchase_order_items')->nullOnDelete();
            $table->string('item_classification', 30); // semi_expendable, ppe
            $table->string('description');
            $table->string('brand_model', 150)->nullable();
            $table->decimal('acquisition_cost', 15, 2);
            $table->date('acquisition_date');
            $table->unsignedInteger('estimated_useful_life_months')->nullable();
            $table->string('condition', 30)->default('serviceable'); // serviceable, damaged, unserviceable, for_repair
            $table->string('status', 30)->default('in_stock'); // in_stock, issued, returned, for_disposal, disposed, lost
            $table->foreignId('current_unit_id')->nullable()->constrained('organizational_units')->nullOnDelete();
            $table->foreignId('current_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'item_classification']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('inventory_stocks');
        Schema::dropIfExists('inspection_acceptance_reports');
        Schema::dropIfExists('delivery_items');
        Schema::dropIfExists('deliveries');
    }
};
