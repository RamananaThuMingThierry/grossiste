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
        Schema::create('supplier_invoice_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supplier_invoice_id')
                ->constrained('supplier_invoices')
                ->restrictOnDelete();

            $table->string('description');

            $table->string('accounting_reference')
                ->nullable();

            $table->decimal('subtotal', 18, 2);

            $table->decimal('discount_amount', 18, 2)
                ->default(0);

            $table->decimal('tax_rate', 5, 2)
                ->default(0);

            $table->decimal('tax_amount', 18, 2)
                ->default(0);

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
        Schema::dropIfExists('supplier_invoice_items');
    }
};
