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
        Schema::table('sales_order_items', function (Blueprint $table) {
            $table->foreignId('product_id')
                ->nullable()
                ->after('line_type')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('product_unit_id')
                ->nullable()
                ->after('product_id')
                ->constrained('product_units')
                ->restrictOnDelete();

            $table->decimal('conversion_factor', 18, 6)
                ->default(1)
                ->after('document_unit');

            $table->decimal('base_quantity', 18, 6)
                ->nullable()
                ->after('document_quantity');

            $table->index(['product_id', 'product_unit_id'], 'sales_order_items_product_unit_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_order_items', function (Blueprint $table) {
            $table->dropIndex('sales_order_items_product_unit_index');
            $table->dropConstrainedForeignId('product_unit_id');
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn(['conversion_factor', 'base_quantity']);
        });
    }
};
