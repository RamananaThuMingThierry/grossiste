<?php

namespace Database\Seeders;

use App\Models\CustomerGroup;
use Illuminate\Database\Seeder;

class CustomerGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['code' => 'STANDARD', 'name' => 'Standard', 'description' => 'Groupe de clients standard.', 'sort_order' => 10],
            ['code' => 'RESELLER', 'name' => 'Revendeur', 'description' => 'Clients revendeurs et distributeurs.', 'sort_order' => 20],
            ['code' => 'VIP', 'name' => 'Privilégié', 'description' => 'Clients bénéficiant d’un suivi privilégié.', 'sort_order' => 30],
        ] as $attributes) {
            CustomerGroup::query()->firstOrCreate(
                ['code' => $attributes['code']],
                [...$attributes, 'is_active' => true],
            );
        }
    }
}
