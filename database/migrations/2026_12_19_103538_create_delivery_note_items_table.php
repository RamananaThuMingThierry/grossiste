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
        Schema::create('delivery_note_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('delivery_note_id')
                ->constrained('delivery_notes')
                ->restrictOnDelete();

            $table->foreignId('sales_order_item_id')
                ->nullable()
                ->constrained('sales_order_items')
                ->restrictOnDelete();

            $table->string('item_reference')->nullable();
            $table->string('description');

            $table->string('document_unit', 50)->nullable();

            $table->decimal('document_quantity', 18, 6);

            $table->text('observations')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_note_items');
    }
};
