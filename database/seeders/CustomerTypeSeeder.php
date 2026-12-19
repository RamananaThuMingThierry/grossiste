<?php

namespace Database\Seeders;

use App\Models\CustomerType;
use Illuminate\Database\Seeder;

class CustomerTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['code' => 'COMPANY', 'name' => 'Entreprise', 'description' => 'Client professionnel ou entreprise.', 'sort_order' => 10],
            ['code' => 'INDIVIDUAL', 'name' => 'Particulier', 'description' => 'Client particulier.', 'sort_order' => 20],
            ['code' => 'OTHER', 'name' => 'Autre', 'description' => 'Autre type de client.', 'sort_order' => 30],
        ] as $attributes) {
            CustomerType::query()->firstOrCreate(
                ['code' => $attributes['code']],
                [...$attributes, 'is_active' => true],
            );
        }
    }
}
