<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $administrator = User::query()->where('matricule', 'USR-0001')->firstOrFail();

        Warehouse::query()->firstOrCreate(
            ['code' => 'DEPOT-001'],
            [
                'name' => 'Entrepôt principal',
                'description' => 'Entrepôt de démonstration principal',
                'address' => 'Adresse de démonstration',
                'city' => 'Antananarivo',
                'is_main' => true,
                'is_active' => true,
                'created_by' => $administrator->id,
            ],
        );

        Warehouse::query()->firstOrCreate(
            ['code' => 'DEPOT-002'],
            [
                'name' => 'Entrepôt secondaire',
                'description' => 'Entrepôt de démonstration secondaire',
                'city' => 'Toamasina',
                'is_main' => false,
                'is_active' => true,
                'created_by' => $administrator->id,
            ],
        );
    }
}
