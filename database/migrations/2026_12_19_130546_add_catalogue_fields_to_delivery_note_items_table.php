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
        Schema::table('delivery_note_items', function (Blueprint $table) {
            $table->string('line_type', 30)
                ->default('PRODUCT')
                ->after('delivery_note_id');

            $table->foreignId('product_id')
                ->nullable()
                ->after('sales_order_item_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('product_unit_id')
                ->nullable()
                ->after('product_id')
                ->constrained('product_units')
                ->restrictOnDelete();

            $table->string('product_name')
                ->nullable()
                ->after('item_reference');

            $table->decimal('conversion_factor', 18, 6)
                ->default(1)
                ->after('document_unit');

            $table->decimal('base_quantity', 18, 6)
                ->nullable()
                ->after('document_quantity');

            $table->index(['product_id', 'product_unit_id'], 'delivery_note_items_product_unit_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('delivery_note_items', function (Blueprint $table) {
            $table->dropIndex('delivery_note_items_product_unit_index');
            $table->dropConstrainedForeignId('product_unit_id');
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn(['line_type', 'product_name', 'conversion_factor', 'base_quantity']);
        });
    }
};
