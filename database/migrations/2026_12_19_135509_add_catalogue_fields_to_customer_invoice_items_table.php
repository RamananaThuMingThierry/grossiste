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
        Schema::table('customer_invoice_items', function (Blueprint $table): void {
            $table->string('line_type', 30)->default('PRODUCT')->after('sales_order_item_id');
            $table->foreignId('product_id')->nullable()->after('line_type')->constrained('products')->restrictOnDelete();
            $table->foreignId('product_unit_id')->nullable()->after('product_id')->constrained('product_units')->restrictOnDelete();
            $table->string('product_name')->nullable()->after('item_reference');
            $table->decimal('conversion_factor', 18, 6)->default(1)->after('document_unit');
            $table->decimal('base_quantity', 18, 6)->nullable()->after('document_quantity');
            $table->text('description')->change();
            $table->index(['customer_invoice_id', 'line_type'], 'cii_invoice_line_type_idx');
            $table->index(['product_id', 'product_unit_id'], 'cii_product_unit_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_invoice_items', function (Blueprint $table): void {
            $table->dropIndex('cii_invoice_line_type_idx');
            $table->dropIndex('cii_product_unit_idx');
            $table->dropConstrainedForeignId('product_unit_id');
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn(['line_type', 'product_name', 'conversion_factor', 'base_quantity']);
            $table->string('description')->change();
        });
    }
};
