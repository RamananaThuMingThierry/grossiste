<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_adjustment_id')
                    ->constrained('stock_adjustments')
                    ->restrictOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('stock_inventory_item_id')
                ->nullable()
                ->constrained('stock_inventory_items')
                ->restrictOnDelete();

            $table->decimal('quantity_before', 18, 6);

            $table->decimal('quantity_after', 18, 6);

            $table->decimal('unit_cost', 15, 2)
                ->default(0);

            $table->text('reason')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique([
                'stock_adjustment_id',
                'product_id'
            ], 'stock_adjustment_items_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
    }
};
