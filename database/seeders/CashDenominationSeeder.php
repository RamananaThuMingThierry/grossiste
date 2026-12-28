<?php

namespace Database\Seeders;

use App\Enums\CashDenominationType;
use App\Models\CashDenomination;
use Illuminate\Database\Seeder;

class CashDenominationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $denominations = [
            ['name' => 'Billet de 20 000 Ar', 'value' => '20000.00', 'type' => CashDenominationType::BANKNOTE, 'sort_order' => 10],
            ['name' => 'Billet de 10 000 Ar', 'value' => '10000.00', 'type' => CashDenominationType::BANKNOTE, 'sort_order' => 20],
            ['name' => 'Billet de 5 000 Ar', 'value' => '5000.00', 'type' => CashDenominationType::BANKNOTE, 'sort_order' => 30],
            ['name' => 'Billet de 2 000 Ar', 'value' => '2000.00', 'type' => CashDenominationType::BANKNOTE, 'sort_order' => 40],
            ['name' => 'Billet de 1 000 Ar', 'value' => '1000.00', 'type' => CashDenominationType::BANKNOTE, 'sort_order' => 50],
            ['name' => 'Billet de 500 Ar', 'value' => '500.00', 'type' => CashDenominationType::BANKNOTE, 'sort_order' => 60],
            ['name' => 'Billet de 200 Ar', 'value' => '200.00', 'type' => CashDenominationType::BANKNOTE, 'sort_order' => 70],
            ['name' => 'Billet de 100 Ar', 'value' => '100.00', 'type' => CashDenominationType::BANKNOTE, 'sort_order' => 80],
            ['name' => 'Pièce de 50 Ar', 'value' => '50.00', 'type' => CashDenominationType::COIN, 'sort_order' => 90],
            ['name' => 'Pièce de 20 Ar', 'value' => '20.00', 'type' => CashDenominationType::COIN, 'sort_order' => 100],
            ['name' => 'Pièce de 10 Ar', 'value' => '10.00', 'type' => CashDenominationType::COIN, 'sort_order' => 110],
        ];

        foreach ($denominations as $denomination) {
            CashDenomination::query()->firstOrCreate(
                ['currency' => 'MGA', 'value' => $denomination['value'], 'type' => $denomination['type']],
                ['name' => $denomination['name'], 'is_active' => true, 'sort_order' => $denomination['sort_order']],
            );
        }
    }
}
