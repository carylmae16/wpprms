<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_items', function (Blueprint $table) {
            $table->string('pricing_reference_type', 60)->nullable()->after('default_unit_cost');
            $table->text('pricing_reference_description')->nullable()->after('pricing_reference_type');
            $table->string('pricing_source_name', 200)->nullable()->after('pricing_reference_description');
            $table->date('price_reference_date')->nullable()->after('pricing_source_name');
            $table->timestamp('price_reviewed_at')->nullable()->after('price_reference_date');
            $table->foreignId('price_updated_by_user_id')->nullable()->after('price_reviewed_at')
                ->constrained('users')->nullOnDelete();
        });

        Schema::create('catalog_item_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalog_item_id')->constrained('catalog_items')->cascadeOnDelete();
            $table->decimal('previous_unit_cost', 15, 2)->nullable();
            $table->decimal('new_unit_cost', 15, 2);
            $table->string('pricing_reference_type', 60)->nullable();
            $table->text('pricing_reference_description')->nullable();
            $table->string('pricing_source_name', 200)->nullable();
            $table->date('price_reference_date')->nullable();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();
            $table->index(['catalog_item_id', 'recorded_at']);
        });

        if (Schema::hasTable('system_settings')) {
            DB::table('system_settings')->insertOrIgnore([
                'key' => 'catalog_price_validity_days',
                'value' => '180',
                'value_type' => 'integer',
                'group' => 'procurement',
                'description' => 'Maximum age in days before a Catalog Item pricing reference is flagged as Outdated (configurable per institutional policy).',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('system_settings')) {
            DB::table('system_settings')->where('key', 'catalog_price_validity_days')->delete();
        }

        Schema::dropIfExists('catalog_item_price_histories');

        Schema::table('catalog_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('price_updated_by_user_id');
            $table->dropColumn([
                'pricing_reference_type',
                'pricing_reference_description',
                'pricing_source_name',
                'price_reference_date',
                'price_reviewed_at',
            ]);
        });
    }
};
