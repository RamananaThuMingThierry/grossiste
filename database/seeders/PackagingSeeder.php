<?php

namespace Database\Seeders;

use App\Models\Packaging;
use App\Models\PackagingType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PackagingSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $packagings = [
            ['type' => 'BOTTLE', 'code' => 'BOTTLE_GLASS_1L', 'name' => 'Bouteille en verre 1 L', 'size' => '1 L', 'material' => 'Verre', 'is_reusable' => true, 'is_returnable' => true, 'is_deposit_required' => true, 'deposit_amount' => 0.25, 'cost_price' => 0.50],
            ['type' => 'BOTTLE', 'code' => 'BOTTLE_PLASTIC_1L', 'name' => 'Bouteille plastique 1 L', 'size' => '1 L', 'material' => 'PET', 'is_reusable' => false, 'is_returnable' => false, 'is_deposit_required' => false, 'deposit_amount' => 0, 'cost_price' => 0.10],
            ['type' => 'CAN', 'code' => 'CAN_ALUMINIUM_33CL', 'name' => 'Canette aluminium 33 cl', 'size' => '33 cl', 'material' => 'Aluminium', 'is_reusable' => false, 'is_returnable' => false, 'is_deposit_required' => false, 'deposit_amount' => 0, 'cost_price' => 0.08],
            ['type' => 'JAR', 'code' => 'JAR_GLASS_500G', 'name' => 'Bocal en verre 500 g', 'size' => '500 g', 'material' => 'Verre', 'is_reusable' => true, 'is_returnable' => true, 'is_deposit_required' => true, 'deposit_amount' => 0.20, 'cost_price' => 0.45],
            ['type' => 'POT', 'code' => 'POT_PLASTIC_1KG', 'name' => 'Pot plastique 1 kg', 'size' => '1 kg', 'material' => 'Polypropylène', 'is_reusable' => false, 'is_returnable' => false, 'is_deposit_required' => false, 'deposit_amount' => 0, 'cost_price' => 0.12],
            ['type' => 'BOX', 'code' => 'BOX_CARDBOARD_SMALL', 'name' => 'Petite boîte en carton', 'size' => '20 × 15 × 10 cm', 'material' => 'Carton', 'is_reusable' => false, 'is_returnable' => false, 'is_deposit_required' => false, 'deposit_amount' => 0, 'cost_price' => 0.30],
            ['type' => 'CARTON', 'code' => 'CARTON_12_BOTTLES', 'name' => 'Carton de 12 bouteilles', 'size' => '12 unités', 'material' => 'Carton', 'is_reusable' => false, 'is_returnable' => false, 'is_deposit_required' => false, 'deposit_amount' => 0, 'cost_price' => 0.75],
            ['type' => 'CRATE', 'code' => 'CRATE_24_BOTTLES', 'name' => 'Casier de 24 bouteilles', 'size' => '24 unités', 'material' => 'Plastique', 'is_reusable' => true, 'is_returnable' => true, 'is_deposit_required' => true, 'deposit_amount' => 3.00, 'cost_price' => 5.00],
            ['type' => 'PALLET', 'code' => 'PALLET_EURO', 'name' => 'Palette Europe', 'size' => '120 × 80 cm', 'material' => 'Bois', 'is_reusable' => true, 'is_returnable' => true, 'is_deposit_required' => true, 'deposit_amount' => 15.00, 'cost_price' => 25.00],
            ['type' => 'PLASTIC_BIN', 'code' => 'BIN_PLASTIC_60L', 'name' => 'Bac plastique 60 L', 'size' => '60 L', 'material' => 'Polyéthylène', 'is_reusable' => true, 'is_returnable' => true, 'is_deposit_required' => false, 'deposit_amount' => 0, 'cost_price' => 12.00],
            ['type' => 'SACK', 'code' => 'SACK_WOVEN_25KG', 'name' => 'Sac tissé 25 kg', 'size' => '25 kg', 'material' => 'Polypropylène tissé', 'is_reusable' => false, 'is_returnable' => false, 'is_deposit_required' => false, 'deposit_amount' => 0, 'cost_price' => 0.18],
            ['type' => 'OTHER', 'code' => 'OTHER_STANDARD', 'name' => 'Emballage standard', 'size' => null, 'material' => null, 'is_reusable' => false, 'is_returnable' => false, 'is_deposit_required' => false, 'deposit_amount' => 0, 'cost_price' => 0],
        ];

        foreach ($packagings as $packagingData) {
            $packagingType = PackagingType::query()
                ->where('code', $packagingData['type'])
                ->firstOrFail();

            unset($packagingData['type']);

            Packaging::query()->firstOrCreate(
                ['code' => $packagingData['code']],
                [
                    ...$packagingData,
                    'packaging_type_id' => $packagingType->id,
                    'description' => null,
                    'image' => null,
                    'is_active' => true,
                ],
            );
        }
    }
}
