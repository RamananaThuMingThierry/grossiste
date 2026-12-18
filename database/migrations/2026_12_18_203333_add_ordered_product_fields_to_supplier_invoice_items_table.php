<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('supplier_invoice_items', function (Blueprint $table): void {
            $table->foreignId('product_id')
                ->nullable()
                ->after('supplier_invoice_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('purchase_order_item_id')
                ->nullable()
                ->after('product_id')
                ->constrained('purchase_order_items')
                ->restrictOnDelete();

            $table->decimal('quantity', 18, 6)->default(1)->after('accounting_reference');
            $table->decimal('unit_price', 18, 2)->default(0)->after('quantity');
        });

        DB::table('supplier_invoice_items')->update([
            'unit_price' => DB::raw('subtotal'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('supplier_invoice_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('purchase_order_item_id');
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn(['quantity', 'unit_price']);
        });
    }
};
