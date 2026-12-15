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
            // ==========================================
            // EMBALLAGES INDIVIDUELS
            // ==========================================
            ['code' => 'UNIT', 'name' => 'Unité', 'is_reusable' => false],
            ['code' => 'BOTTLE', 'name' => 'Bouteille', 'is_reusable' => true],
            ['code' => 'CAN', 'name' => 'Canette', 'is_reusable' => false],
            ['code' => 'JAR', 'name' => 'Bocal', 'is_reusable' => true],
            ['code' => 'POT', 'name' => 'Pot', 'is_reusable' => false],
            ['code' => 'FLASK', 'name' => 'Flacon', 'is_reusable' => false],
            ['code' => 'TUBE', 'name' => 'Tube', 'is_reusable' => false],

            // ==========================================
            // EMBALLAGES SOUPLES
            // ==========================================
            ['code' => 'BAG', 'name' => 'Sac', 'is_reusable' => false],
            ['code' => 'SACK', 'name' => 'Sachet', 'is_reusable' => false],
            ['code' => 'PACKET', 'name' => 'Paquet', 'is_reusable' => false],
            ['code' => 'POUCH', 'name' => 'Pochette', 'is_reusable' => false],
            ['code' => 'WRAP', 'name' => 'Film plastique', 'is_reusable' => false],

            // ==========================================
            // EMBALLAGES DE REGROUPEMENT
            // ==========================================
            ['code' => 'BOX', 'name' => 'Boîte', 'is_reusable' => false],
            ['code' => 'CARTON', 'name' => 'Carton', 'is_reusable' => false],
            ['code' => 'CRATE', 'name' => 'Casier', 'is_reusable' => true],
            ['code' => 'PACK', 'name' => 'Pack', 'is_reusable' => false],
            ['code' => 'TRAY', 'name' => 'Plateau', 'is_reusable' => false],
            ['code' => 'BASKET', 'name' => 'Panier', 'is_reusable' => true],

            // ==========================================
            // EMBALLAGES DE STOCKAGE ET TRANSPORT
            // ==========================================
            ['code' => 'PALLET', 'name' => 'Palette', 'is_reusable' => true],
            ['code' => 'CONTAINER', 'name' => 'Conteneur', 'is_reusable' => true],
            ['code' => 'JERRYCAN', 'name' => 'Bidon', 'is_reusable' => true],
            ['code' => 'BUCKET', 'name' => 'Seau', 'is_reusable' => true],
            ['code' => 'DRUM', 'name' => 'Fût', 'is_reusable' => true],
            ['code' => 'BARREL', 'name' => 'Tonneau', 'is_reusable' => true],
            ['code' => 'PLASTIC_BIN', 'name' => 'Bac plastique', 'is_reusable' => true],
            ['code' => 'WOODEN_BOX', 'name' => 'Caisse en bois', 'is_reusable' => true],

            // ==========================================
            // AUTRES
            // ==========================================
            ['code' => 'OTHER', 'name' => 'Autre', 'is_reusable' => false],

        ] as $packagingType) {
            PackagingType::query()->firstOrCreate(
                ['code' => $packagingType['code']],
                [...$packagingType, 'is_active' => true],
            );
        }
    }
}
