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
        Schema::create('sales_order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sales_order_id')
                ->constrained('sales_orders')
                ->restrictOnDelete();

            $table->string('line_type', 30)->default('PRODUCT');

            // Informations historiques
            $table->string('item_reference')->nullable();
            $table->string('product_name')->nullable();
            $table->text('description')->nullable();

            $table->string('document_unit', 50)->nullable();

            $table->decimal('document_quantity', 18, 6);

            $table->decimal('document_unit_price', 18, 2);

            // Informations financières
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('discount_amount', 18, 2)->default(0);

            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);

            $table->decimal('total_amount', 18, 2)->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['sales_order_id', 'line_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_order_items');
    }
};
