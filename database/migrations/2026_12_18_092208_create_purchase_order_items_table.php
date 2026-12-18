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
        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();

            // Bon de commande
            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders')
                ->restrictOnDelete();

            // Type de ligne : PRODUCT ou SERVICE
            $table->string('line_type', 30)->default('PRODUCT');

            // Relations avec le catalogue
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('product_unit_id')
                ->nullable()
                ->constrained('product_units')
                ->restrictOnDelete();

            // Informations historiques du produit (snapshot)
            $table->string('item_reference')->nullable();
            $table->string('product_name')->nullable();
            $table->text('description')->nullable();

            // Conditionnement historique
            $table->string('document_unit', 50)->nullable();

            $table->decimal('conversion_factor', 18, 6)
                ->default(1);

            // Quantités documentaires
            $table->decimal('document_quantity', 18, 6);

            $table->decimal('base_quantity', 18, 6)
                ->nullable();

            // Informations financières du document
            $table->decimal('document_unit_cost', 18, 2)
                ->nullable();

            $table->decimal('document_amount', 18, 2)
                ->nullable();

            // Informations complémentaires
            $table->text('notes')->nullable();

            $table->timestamps();

            // Index
            $table->index(['purchase_order_id', 'line_type']);
            $table->index(['product_id', 'product_unit_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
    }
};
