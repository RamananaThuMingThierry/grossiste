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
        if (! Schema::hasColumn('product_prices', 'warehouse_id')) {
            $hasLegacyPrices = DB::table('product_prices')->exists();
            Schema::table('product_prices', function (Blueprint $table) use ($hasLegacyPrices): void {
                $table->foreignId('warehouse_id')->nullable($hasLegacyPrices);
            });
        }

        $hasWarehouseForeignKey = collect(Schema::getForeignKeys('product_prices'))
            ->contains(fn (array $foreignKey): bool => $foreignKey['columns'] === ['warehouse_id']);

        Schema::table('product_prices', function (Blueprint $table) use ($hasWarehouseForeignKey): void {
            if (! $hasWarehouseForeignKey) {
                $table->foreign('warehouse_id')->references('id')->on('warehouses')->restrictOnDelete();
            }
            if (! Schema::hasIndex('product_prices', 'product_prices_unit_warehouse_unique')) {
                $table->unique(['product_unit_id', 'warehouse_id'], 'product_prices_unit_warehouse_unique');
            }
            if (! Schema::hasIndex('product_prices', 'product_prices_warehouse_id_is_active_index')) {
                $table->index(['warehouse_id', 'is_active']);
            }
        });

        if (Schema::hasIndex('product_prices', 'product_prices_product_unit_id_unique')) {
            Schema::table('product_prices', function (Blueprint $table): void {
                $table->dropUnique('product_prices_product_unit_id_unique');
            });
        }
    }

    /**
     * The installation schema includes warehouse scope. Preserve it and its prices on rollback.
     */
    public function down(): void {}
};
