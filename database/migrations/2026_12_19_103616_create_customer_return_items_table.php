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
        Schema::create('customer_return_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_return_id')
                ->constrained('customer_returns')
                ->restrictOnDelete();

            $table->foreignId('delivery_note_item_id')
                ->nullable()
                ->constrained('delivery_note_items')
                ->restrictOnDelete();

            $table->foreignId('customer_invoice_item_id')
                ->nullable()
                ->constrained('customer_invoice_items')
                ->restrictOnDelete();

            $table->string('description');

            $table->string('document_unit', 50)->nullable();

            $table->decimal('document_quantity', 18, 6);

            $table->decimal('document_amount', 18, 2)
                ->nullable();

            $table->string('condition', 30)->nullable();

            $table->text('reason')->nullable();
            $table->text('observations')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_return_items');
    }
};
