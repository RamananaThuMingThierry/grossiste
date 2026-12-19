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
        Schema::create('customer_invoice_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_invoice_id')
                ->constrained('customer_invoices')
                ->restrictOnDelete();

            $table->foreignId('sales_order_item_id')
                ->nullable()
                ->constrained('sales_order_items')
                ->restrictOnDelete();

            $table->string('item_reference')->nullable();

            $table->string('description');

            $table->string('accounting_reference')->nullable();

            $table->string('document_unit', 50)->nullable();

            $table->decimal('document_quantity', 18, 6);

            $table->decimal('document_unit_price', 18, 2);

            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('discount_amount', 18, 2)->default(0);

            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);

            $table->decimal('total_amount', 18, 2);

            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_invoice_items');
    }
};
