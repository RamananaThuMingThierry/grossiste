<?php

namespace Database\Seeders;

use App\Models\CashRegister;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class CashRegisterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $administrator = User::query()->where('matricule', 'USR-0001')->firstOrFail();

        foreach ([
            'DEPOT-001' => ['code' => 'CAISSE-001', 'name' => 'Caisse principale'],
            'DEPOT-002' => ['code' => 'CAISSE-002', 'name' => 'Caisse secondaire'],
        ] as $warehouseCode => $registerData) {
            $warehouse = Warehouse::query()->where('code', $warehouseCode)->firstOrFail();

            CashRegister::query()->firstOrCreate(
                ['code' => $registerData['code']],
                [
                    'warehouse_id' => $warehouse->id,
                    'name' => $registerData['name'],
                    'description' => 'Caisse de démonstration rattachée à '.$warehouse->name.'.',
                    'location' => 'Accueil',
                    'currency' => 'MGA',
                    'requires_closing_validation' => true,
                    'blind_count_enabled' => true,
                    'is_active' => true,
                    'created_by' => $administrator->id,
                ],
            );
        }
    }
}
