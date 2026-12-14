<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['code' => 'PIECE', 'name' => 'Pièce', 'symbol' => 'pc', 'allows_decimal' => false],
            ['code' => 'KG', 'name' => 'Kilogramme', 'symbol' => 'kg', 'allows_decimal' => true],
            ['code' => 'G', 'name' => 'Gramme', 'symbol' => 'g', 'allows_decimal' => true],
            ['code' => 'L', 'name' => 'Litre', 'symbol' => 'L', 'allows_decimal' => true],
            ['code' => 'ML', 'name' => 'Millilitre', 'symbol' => 'ml', 'allows_decimal' => true],
        ] as $unit) {
            Unit::query()->firstOrCreate(
                ['code' => $unit['code']],
                [...$unit, 'is_active' => true],
            );
        }
    }
}
