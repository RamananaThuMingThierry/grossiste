<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            [
                'code' => 'CASH',
                'name' => 'Espèces',
                'type' => 'CASH',
                'icon' => 'banknote',
                'color' => '#059669',
                'requires_reference' => false,
            ],
            [
                'code' => 'MVOLA',
                'name' => 'MVola',
                'type' => 'MOBILE_MONEY',
                'icon' => 'smartphone',
                'color' => '#65A30D',
                'requires_reference' => true,
            ],
            [
                'code' => 'ORANGE_MONEY',
                'name' => 'Orange Money',
                'type' => 'MOBILE_MONEY',
                'icon' => 'smartphone',
                'color' => '#F97316',
                'requires_reference' => true,
            ],
            [
                'code' => 'AIRTEL_MONEY',
                'name' => 'Airtel Money',
                'type' => 'MOBILE_MONEY',
                'icon' => 'smartphone',
                'color' => '#DC2626',
                'requires_reference' => true,
            ],
            [
                'code' => 'BANK_TRANSFER',
                'name' => 'Virement bancaire',
                'type' => 'BANK_TRANSFER',
                'icon' => 'landmark',
                'color' => '#2563EB',
                'requires_reference' => true,
            ],
            [
                'code' => 'CHEQUE',
                'name' => 'Chèque',
                'type' => 'CHEQUE',
                'icon' => 'file-text',
                'color' => '#7C3AED',
                'requires_reference' => true,
            ],
            [
                'code' => 'CARD',
                'name' => 'Carte bancaire',
                'type' => 'CARD',
                'icon' => 'credit-card',
                'color' => '#475569',
                'requires_reference' => true,
            ],
        ];

        foreach ($methods as $index => $method) {
            PaymentMethod::firstOrCreate(
                ['code' => $method['code']],
                array_merge($method, [
                    'sort_order' => $index + 1,
                    'is_active' => true,
                    'requires_attachment' => false,
                ])
            );
        }
    }
}