<?php

namespace Database\Seeders;

use App\Models\PackagingType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PackagingTypeSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['code' => 'UNIT', 'name' => 'Unité', 'is_reusable' => false],
            ['code' => 'BOX', 'name' => 'Boîte', 'is_reusable' => false],
            ['code' => 'BAG', 'name' => 'Sac', 'is_reusable' => false],
            ['code' => 'BOTTLE', 'name' => 'Bouteille', 'is_reusable' => true],
            ['code' => 'CARTON', 'name' => 'Carton', 'is_reusable' => false],
            ['code' => 'SACK', 'name' => 'Sachet', 'is_reusable' => false],
        ] as $packagingType) {
            PackagingType::query()->firstOrCreate(
                ['code' => $packagingType['code']],
                [...$packagingType, 'is_active' => true],
            );
        }
    }
}
