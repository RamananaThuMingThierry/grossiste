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
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                    ->constrained('products')
                    ->restrictOnDelete();

            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->decimal('quantity', 18, 6)->default(0);

            $table->decimal('damaged_quantity', 18, 6)
                ->default(0);

            $table->decimal('minimum_quantity', 18, 6)
                ->default(0);

            $table->decimal('maximum_quantity', 18, 6)
                ->nullable();

            $table->decimal('average_cost', 15, 2)
                ->default(0);

            $table->timestamp('last_movement_at')->nullable();
            $table->timestamp('last_counted_at')->nullable();

            $table->timestamps();

            $table->unique([
                'product_id',
                'warehouse_id'
            ]);

            $table->index(['warehouse_id', 'quantity']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
