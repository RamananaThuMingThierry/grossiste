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
        Schema::create('supplier_credit_note_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('supplier_credit_note_id')
                ->constrained('supplier_credit_notes')
                ->restrictOnDelete();

            $table->foreignId('supplier_invoice_item_id')
                ->nullable()
                ->constrained('supplier_invoice_items')
                ->restrictOnDelete();

            $table->string('description');

            $table->decimal('subtotal', 18, 2);

            $table->decimal('tax_amount', 18, 2)
                ->default(0);

            $table->decimal('total_amount', 18, 2);

            $table->text('reason')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_credit_note_items');
    }
};
