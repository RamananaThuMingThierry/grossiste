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
        Schema::create('supplier_return_items', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('supplier_return_id')
                ->constrained('supplier_returns')
                ->restrictOnDelete();

            $table->foreignId('goods_receipt_item_id')
                ->nullable()
                ->constrained('goods_receipt_items')
                ->restrictOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('product_unit_id')
                ->nullable()
                ->constrained('product_units')
                ->restrictOnDelete();

            $table->string('item_reference')->nullable();
            $table->string('product_name')->nullable();
            $table->string('description');
            $table->string('document_unit', 50)->nullable();

            $table->decimal('conversion_factor', 18, 6)->default(1);
            $table->decimal('document_quantity', 18, 6);
            $table->decimal('base_quantity', 18, 6);
            $table->decimal('unit_cost', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2)->default(0);

            $table->text('reason')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(['supplier_return_id', 'goods_receipt_item_id'], 'supplier_return_receipt_item_unique');
            $table->index(['supplier_return_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_return_items');
    }
};
