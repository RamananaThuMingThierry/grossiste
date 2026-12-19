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
        Schema::create('customer_credit_note_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_credit_note_id')
                ->constrained('customer_credit_notes')
                ->restrictOnDelete();

            $table->foreignId('customer_invoice_item_id')
                ->nullable()
                ->constrained('customer_invoice_items')
                ->restrictOnDelete();

            $table->foreignId('customer_return_item_id')
                ->nullable()
                ->constrained('customer_return_items')
                ->restrictOnDelete();

            $table->string('description');

            $table->decimal('subtotal', 18, 2)->default(0);

            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);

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
        Schema::dropIfExists('customer_credit_note_items');
    }
};
