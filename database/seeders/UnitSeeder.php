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
            // ==========================================
            // UNITÉS DE COMPTAGE
            // ==========================================
            ['code' => 'UNIT', 'name' => 'Unité', 'symbol' => 'U', 'allows_decimal' => false],
            ['code' => 'PIECE', 'name' => 'Pièce', 'symbol' => 'pc', 'allows_decimal' => false],
            ['code' => 'PAIR', 'name' => 'Paire', 'symbol' => 'pr', 'allows_decimal' => false],
            ['code' => 'DOZEN', 'name' => 'Douzaine', 'symbol' => 'dz', 'allows_decimal' => false],
            ['code' => 'LOT', 'name' => 'Lot', 'symbol' => 'lot', 'allows_decimal' => false],

            // ==========================================
            // CONDITIONNEMENTS
            // ==========================================
            ['code' => 'BOTTLE', 'name' => 'Bouteille', 'symbol' => 'BT', 'allows_decimal' => false],
            ['code' => 'CRATE', 'name' => 'Casier', 'symbol' => 'CAS', 'allows_decimal' => false],
            ['code' => 'CARTON', 'name' => 'Carton', 'symbol' => 'CTN', 'allows_decimal' => false],
            ['code' => 'PACK', 'name' => 'Pack', 'symbol' => 'PK', 'allows_decimal' => false],
            ['code' => 'BOX', 'name' => 'Boîte', 'symbol' => 'BOX', 'allows_decimal' => false],
            ['code' => 'BAG', 'name' => 'Sac', 'symbol' => 'SAC', 'allows_decimal' => false],
            ['code' => 'SACHET', 'name' => 'Sachet', 'symbol' => 'SCH', 'allows_decimal' => false],
            ['code' => 'PACKET', 'name' => 'Paquet', 'symbol' => 'PQT', 'allows_decimal' => false],
            ['code' => 'PALLET', 'name' => 'Palette', 'symbol' => 'PAL', 'allows_decimal' => false],
            ['code' => 'CAN', 'name' => 'Canette', 'symbol' => 'CAN', 'allows_decimal' => false],
            ['code' => 'JAR', 'name' => 'Bocal', 'symbol' => 'BCL', 'allows_decimal' => false],
            ['code' => 'POT', 'name' => 'Pot', 'symbol' => 'POT', 'allows_decimal' => false],
            ['code' => 'CONTAINER', 'name' => 'Bidon', 'symbol' => 'BDN', 'allows_decimal' => false],
            ['code' => 'BUCKET', 'name' => 'Seau', 'symbol' => 'SEA', 'allows_decimal' => false],
            ['code' => 'ROLL', 'name' => 'Rouleau', 'symbol' => 'RL', 'allows_decimal' => false],
            ['code' => 'TUBE', 'name' => 'Tube', 'symbol' => 'TB', 'allows_decimal' => false],
            ['code' => 'BUNDLE', 'name' => 'Botte', 'symbol' => 'BOT', 'allows_decimal' => false],
            ['code' => 'TRAY', 'name' => 'Plateau', 'symbol' => 'PLT', 'allows_decimal' => false],
            ['code' => 'REAM', 'name' => 'Rame', 'symbol' => 'RM', 'allows_decimal' => false],

            // ==========================================
            // UNITÉS DE MASSE
            // ==========================================
            ['code' => 'MG', 'name' => 'Milligramme', 'symbol' => 'mg', 'allows_decimal' => true],
            ['code' => 'G', 'name' => 'Gramme', 'symbol' => 'g', 'allows_decimal' => true],
            ['code' => 'KG', 'name' => 'Kilogramme', 'symbol' => 'kg', 'allows_decimal' => true],
            ['code' => 'QUINTAL', 'name' => 'Quintal', 'symbol' => 'q', 'allows_decimal' => true],
            ['code' => 'TON', 'name' => 'Tonne', 'symbol' => 't', 'allows_decimal' => true],

            // ==========================================
            // UNITÉS DE VOLUME
            // ==========================================
            ['code' => 'ML', 'name' => 'Millilitre', 'symbol' => 'ml', 'allows_decimal' => true],
            ['code' => 'CL', 'name' => 'Centilitre', 'symbol' => 'cl', 'allows_decimal' => true],
            ['code' => 'DL', 'name' => 'Décilitre', 'symbol' => 'dl', 'allows_decimal' => true],
            ['code' => 'L', 'name' => 'Litre', 'symbol' => 'L', 'allows_decimal' => true],
            ['code' => 'HL', 'name' => 'Hectolitre', 'symbol' => 'hL', 'allows_decimal' => true],
            ['code' => 'M3', 'name' => 'Mètre cube', 'symbol' => 'm³', 'allows_decimal' => true],

            // ==========================================
            // UNITÉS DE LONGUEUR
            // ==========================================
            ['code' => 'MM', 'name' => 'Millimètre', 'symbol' => 'mm', 'allows_decimal' => true],
            ['code' => 'CM', 'name' => 'Centimètre', 'symbol' => 'cm', 'allows_decimal' => true],
            ['code' => 'M', 'name' => 'Mètre', 'symbol' => 'm', 'allows_decimal' => true],
            ['code' => 'KM', 'name' => 'Kilomètre', 'symbol' => 'km', 'allows_decimal' => true],

            // ==========================================
            // UNITÉS DE SURFACE
            // ==========================================
            ['code' => 'CM2', 'name' => 'Centimètre carré', 'symbol' => 'cm²', 'allows_decimal' => true],
            ['code' => 'M2', 'name' => 'Mètre carré', 'symbol' => 'm²', 'allows_decimal' => true],

        ] as $unit) {
            Unit::query()->firstOrCreate(
                ['code' => $unit['code']],
                [...$unit, 'is_active' => true],
            );
        }
    }
}
