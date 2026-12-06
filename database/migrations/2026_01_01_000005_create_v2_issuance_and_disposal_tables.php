<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issuance_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no', 60)->unique();
            $table->foreignId('organizational_unit_id')->constrained('organizational_units')->restrictOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('target_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->text('purpose');
            $table->string('status', 40)->default('draft'); // draft, submitted, availability_checked, pending_approval, approved, rejected, partially_issued, issued, acknowledged, cancelled
            $table->foreignId('checked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('issuance_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issuance_request_id')->constrained('issuance_requests')->cascadeOnDelete();
            $table->foreignId('catalog_item_id')->constrained('catalog_items')->restrictOnDelete();
            $table->unsignedInteger('quantity_requested');
            $table->unsignedInteger('quantity_approved')->default(0);
            $table->unsignedInteger('quantity_issued')->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('issuances', function (Blueprint $table) {
            $table->id();
            $table->string('issuance_no', 60)->unique();
            $table->foreignId('issuance_request_id')->nullable()->constrained('issuance_requests')->nullOnDelete();
            $table->string('document_type', 20); // RIS, ICS, PAR
            $table->foreignId('organizational_unit_id')->constrained('organizational_units')->restrictOnDelete();
            $table->foreignId('accountable_employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('issued_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at');
            $table->string('status', 40)->default('issued_pending_ack'); // issued_pending_ack, acknowledged, cancelled
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index(['document_type', 'status']);
        });

        Schema::create('issuance_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issuance_id')->constrained('issuances')->cascadeOnDelete();
            $table->foreignId('issuance_request_item_id')->nullable()->constrained('issuance_request_items')->nullOnDelete();
            $table->foreignId('catalog_item_id')->constrained('catalog_items')->restrictOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->restrictOnDelete();
            $table->unsignedInteger('quantity_issued')->default(1);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('property_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->restrictOnDelete();
            $table->foreignId('organizational_unit_id')->constrained('organizational_units')->restrictOnDelete();
            $table->foreignId('accountable_employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('issuance_item_id')->nullable()->constrained('issuance_items')->nullOnDelete();
            $table->string('document_type', 20); // ICS, PAR, PTR
            $table->string('document_no', 60);
            $table->timestamp('assigned_at');
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ended_at')->nullable();
            $table->string('end_reason', 60)->nullable(); // transferred, returned, surrendered_for_disposal, lost
            $table->foreignId('assigned_by_user_id')->constrained('users')->restrictOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index(['property_id', 'ended_at']);
            $table->index(['accountable_employee_id', 'ended_at']);
        });

        Schema::create('receipt_acknowledgments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issuance_id')->unique()->constrained('issuances')->restrictOnDelete();
            $table->foreignId('acknowledged_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->timestamp('acknowledged_at');
            $table->string('confirmation_method', 40)->default('portal_click');
            $table->string('ip_address', 45)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('property_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_no', 60)->unique();
            $table->foreignId('property_id')->constrained('properties')->restrictOnDelete();
            $table->foreignId('from_unit_id')->constrained('organizational_units')->restrictOnDelete();
            $table->foreignId('from_employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('returned_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('received_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('return_reason', 60); // end_of_assignment, transfer, damaged_unserviceable
            $table->string('condition_on_return', 40); // serviceable, damaged, unserviceable, for_repair
            $table->timestamp('returned_at');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('disposal_requests', function (Blueprint $table) {
            $table->id();
            $table->string('disposal_no', 60)->unique();
            $table->string('form_type', 20)->default('IIRUP'); // IIRUP, IIRUSP, WMR
            $table->foreignId('organizational_unit_id')->constrained('organizational_units')->restrictOnDelete();
            $table->foreignId('reported_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 40)->default('reported'); // reported, surrendered, inspected, pending_authorization, authorized, rejected, disposed
            $table->foreignId('inspected_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('inspected_at')->nullable();
            $table->text('inspection_findings')->nullable();
            $table->string('recommended_method', 60)->nullable();
            $table->foreignId('authorized_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('authorized_at')->nullable();
            $table->text('authorization_remarks')->nullable();
            $table->string('disposal_method', 60)->nullable(); // public_auction, transfer_without_cost, donation, sale, destruction_condemnation
            $table->date('disposal_date')->nullable();
            $table->text('disposal_details')->nullable();
            $table->decimal('proceeds_amount', 15, 2)->nullable();
            $table->foreignId('executed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('disposal_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disposal_request_id')->constrained('disposal_requests')->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->restrictOnDelete();
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('acquisition_cost', 15, 2)->default(0);
            $table->decimal('appraised_value', 15, 2)->nullable();
            $table->string('condition_summary', 150)->nullable();
            $table->text('inspection_notes')->nullable();
            $table->string('item_status', 30)->default('pending'); // pending, inspected, authorized, disposed, rejected
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disposal_items');
        Schema::dropIfExists('disposal_requests');
        Schema::dropIfExists('property_returns');
        Schema::dropIfExists('receipt_acknowledgments');
        Schema::dropIfExists('property_assignments');
        Schema::dropIfExists('issuance_items');
        Schema::dropIfExists('issuances');
        Schema::dropIfExists('issuance_request_items');
        Schema::dropIfExists('issuance_requests');
    }
};
