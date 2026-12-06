<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('award_reference_no', 100)->nullable()->after('supplier_tin');
            $table->date('award_date')->nullable()->after('award_reference_no');
            $table->decimal('estimated_total_amount', 15, 2)->default(0)->after('delivery_terms');
            $table->decimal('price_variance', 15, 2)->default(0)->after('total_amount');
            $table->text('exceeds_estimate_justification')->nullable()->after('price_variance');
            $table->foreignId('exception_approved_by_user_id')->nullable()->after('approved_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('exception_approved_at')->nullable()->after('exception_approved_by_user_id');
        });

        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->decimal('estimated_unit_cost', 15, 2)->default(0)->after('quantity_ordered');
            $table->decimal('estimated_total_cost', 15, 2)->default(0)->after('estimated_unit_cost');
            $table->decimal('price_variance', 15, 2)->default(0)->after('total_cost');
        });

        // Non-destructively backfill estimated totals on pre-existing historical POs
        DB::table('purchase_order_items')
            ->where('estimated_unit_cost', 0)
            ->update([
                'estimated_unit_cost' => DB::raw('unit_cost'),
                'estimated_total_cost' => DB::raw('total_cost'),
                'price_variance' => 0,
            ]);

        DB::table('purchase_orders')
            ->where('estimated_total_amount', 0)
            ->update([
                'estimated_total_amount' => DB::raw('total_amount'),
                'price_variance' => 0,
            ]);
    }

    public function down(): void
    {
        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->dropColumn([
                'estimated_unit_cost',
                'estimated_total_cost',
                'price_variance',
            ]);
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exception_approved_by_user_id');
            $table->dropColumn([
                'award_reference_no',
                'award_date',
                'estimated_total_amount',
                'price_variance',
                'exceeds_estimate_justification',
                'exception_approved_at',
            ]);
        });
    }
};
