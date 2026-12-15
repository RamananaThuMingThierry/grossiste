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
        Schema::create('stock_inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_inventory_id')
                ->constrained('stock_inventories')
                ->restrictOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->decimal('expected_quantity', 18, 6)
                ->default(0);

            $table->decimal('counted_quantity', 18, 6)
                ->nullable();

            $table->decimal('damaged_quantity', 18, 6)
                ->nullable();

            $table->decimal('unit_cost', 15, 2)
                ->default(0);

            $table->foreignId('counted_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('counted_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique([
                'stock_inventory_id',
                'product_id'
            ], 'stock_inventory_items_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_inventory_items');
    }
};
