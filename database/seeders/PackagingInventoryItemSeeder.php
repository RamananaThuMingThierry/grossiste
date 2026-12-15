<?php

namespace Database\Seeders;

use App\Enums\PackagingCondition;
use App\Enums\PackagingInventoryStatus;
use App\Models\Packaging;
use App\Models\PackagingInventory;
use App\Models\PackagingInventoryItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class PackagingInventoryItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $administrator = User::query()
            ->where('matricule', 'USR-0001')
            ->firstOrFail();

        $inventories = PackagingInventory::query()
            ->where('reference', 'like', 'INV-%-DEMO-%')
            ->orderBy('id')
            ->get();

        foreach ($inventories as $inventory) {
            $packagings = Packaging::query()
                ->where('is_active', true)
                ->with(['stocks' => fn ($query) => $query->where('warehouse_id', $inventory->warehouse_id)])
                ->orderBy('id')
                ->get(['id', 'cost_price']);

            foreach ($packagings as $packagingIndex => $packaging) {
                $stock = $packaging->stocks->first();
                $quantities = [
                    PackagingCondition::FULL->value => $stock?->full_quantity ?? 0,
                    PackagingCondition::EMPTY->value => $stock?->empty_quantity ?? 0,
                    PackagingCondition::DAMAGED->value => $stock?->damaged_quantity ?? 0,
                ];

                foreach (array_values($quantities) as $conditionIndex => $expectedQuantity) {
                    $condition = array_keys($quantities)[$conditionIndex];
                    $itemIndex = $packagingIndex * count(PackagingCondition::cases()) + $conditionIndex;
                    $hasDemoCount = $inventory->status === PackagingInventoryStatus::IN_PROGRESS
                        && $itemIndex < 3;

                    PackagingInventoryItem::query()->firstOrCreate(
                        [
                            'packaging_inventory_id' => $inventory->id,
                            'packaging_id' => $packaging->id,
                            'condition' => $condition,
                        ],
                        [
                            'expected_quantity' => $expectedQuantity,
                            'counted_quantity' => $hasDemoCount ? $expectedQuantity : null,
                            'unit_cost' => $packaging->cost_price,
                            'counted_by' => $hasDemoCount ? $administrator->id : null,
                            'counted_at' => $hasDemoCount ? now()->subMinutes(15 - $itemIndex) : null,
                            'notes' => null,
                        ],
                    );
                }
            }
        }
    }
}
