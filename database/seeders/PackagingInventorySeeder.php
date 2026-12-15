<?php

namespace Database\Seeders;

use App\Enums\PackagingInventoryStatus;
use App\Models\PackagingInventory;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class PackagingInventorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $administrator = User::query()
            ->where('matricule', 'USR-0001')
            ->firstOrFail();

        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'code']);

        foreach ($warehouses as $warehouse) {
            foreach ([
                [
                    'reference' => sprintf('INV-%s-DEMO-DRAFT', $warehouse->code),
                    'status' => PackagingInventoryStatus::DRAFT,
                    'started_at' => null,
                ],
                [
                    'reference' => sprintf('INV-%s-DEMO-ONGOING', $warehouse->code),
                    'status' => PackagingInventoryStatus::IN_PROGRESS,
                    'started_at' => now()->subHour(),
                ],
            ] as $demoInventory) {
                PackagingInventory::query()->firstOrCreate(
                    ['reference' => $demoInventory['reference']],
                    [
                        'warehouse_id' => $warehouse->id,
                        'status' => $demoInventory['status'],
                        'inventory_date' => now()->toDateString(),
                        'started_at' => $demoInventory['started_at'],
                        'created_by' => $administrator->id,
                        'notes' => 'Inventaire de démonstration.',
                    ],
                );
            }
        }
    }
}
