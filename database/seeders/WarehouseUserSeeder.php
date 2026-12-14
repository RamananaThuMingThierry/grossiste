<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseUser;
use Illuminate\Database\Seeder;

class WarehouseUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $administrator = User::query()->where('matricule', 'USR-0001')->firstOrFail();

        foreach (['DEPOT-001' => true, 'DEPOT-002' => false] as $warehouseCode => $isDefault) {
            $warehouse = Warehouse::query()->where('code', $warehouseCode)->firstOrFail();

            WarehouseUser::query()->updateOrCreate(
                [
                    'warehouse_id' => $warehouse->id,
                    'user_id' => $administrator->id,
                ],
                [
                    'is_default' => $isDefault,
                    'is_active' => true,
                    'assigned_by' => $administrator->id,
                ],
            );
        }
    }
}
