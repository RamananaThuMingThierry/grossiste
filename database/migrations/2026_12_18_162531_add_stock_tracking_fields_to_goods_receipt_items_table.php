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
        Schema::table('goods_receipt_items', function (Blueprint $table): void {
            $table->foreignId('product_id')->nullable()->after('purchase_order_item_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('product_unit_id')->nullable()->after('product_id')->constrained('product_units')->restrictOnDelete();
            $table->string('item_reference')->nullable()->after('product_unit_id');
            $table->string('product_name')->nullable()->after('item_reference');
            $table->decimal('conversion_factor', 18, 6)->default(1)->after('document_unit');
            $table->decimal('ordered_quantity', 18, 6)->nullable()->after('conversion_factor');
            $table->decimal('base_quantity', 18, 6)->nullable()->after('observed_quantity');
            $table->decimal('damaged_base_quantity', 18, 6)->default(0)->after('base_quantity');
            $table->decimal('unit_cost', 18, 2)->nullable()->after('damaged_base_quantity');
            $table->index(['product_id', 'product_unit_id']);
        });

        Schema::table('goods_receipts', function (Blueprint $table): void {
            $table->index(['status', 'receipt_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('goods_receipts', function (Blueprint $table): void {
            $table->dropIndex(['status', 'receipt_date']);
        });

        Schema::table('goods_receipt_items', function (Blueprint $table): void {
            $table->dropIndex(['product_id', 'product_unit_id']);
            $table->dropConstrainedForeignId('product_unit_id');
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn([
                'item_reference', 'product_name', 'conversion_factor', 'ordered_quantity',
                'base_quantity', 'damaged_base_quantity', 'unit_cost',
            ]);
        });
    }
};
