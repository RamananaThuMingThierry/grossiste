<?php

namespace Database\Seeders;

use App\Models\Packaging;
use App\Models\PackagingStock;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class PackagingStockSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id']);
        $packagings = Packaging::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id']);

        foreach ($warehouses as $warehouseIndex => $warehouse) {
            foreach ($packagings as $packagingIndex => $packaging) {
                PackagingStock::query()->firstOrCreate(
                    [
                        'warehouse_id' => $warehouse->id,
                        'packaging_id' => $packaging->id,
                    ],
                    [
                        'full_quantity' => 35 + ($warehouseIndex * 7) + ($packagingIndex * 11),
                        'empty_quantity' => 5 + ($warehouseIndex * 3) + ($packagingIndex * 2),
                        'damaged_quantity' => $packagingIndex % 4,
                        'minimum_quantity' => 12 + (($packagingIndex % 5) * 3),
                        'last_counted_at' => now()->subDays(($warehouseIndex + $packagingIndex) % 14),
                    ],
                );
            }
        }
    }
}
