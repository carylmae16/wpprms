<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->string('default_item_type', 30)->default('consumable'); // consumable, semi_expendable, ppe
            $table->string('coa_account_code', 50)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('catalog_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('item_categories')->restrictOnDelete();
            $table->string('item_code', 60)->unique();
            $table->string('name');
            $table->text('specifications')->nullable();
            $table->string('unit_of_measure', 50);
            $table->string('item_type', 30)->default('consumable'); // consumable, semi_expendable, ppe
            $table->decimal('default_unit_cost', 15, 2)->default(0);
            $table->unsignedInteger('reorder_level')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['item_type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_items');
        Schema::dropIfExists('item_categories');
    }
};
