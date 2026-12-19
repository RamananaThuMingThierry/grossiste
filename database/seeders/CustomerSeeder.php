<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\CustomerType;
use Illuminate\Database\Seeder;
use RuntimeException;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $companyType = CustomerType::query()->where('code', 'COMPANY')->first();
        $individualType = CustomerType::query()->where('code', 'INDIVIDUAL')->first();
        $standardGroup = CustomerGroup::query()->where('code', 'STANDARD')->first();
        $resellerGroup = CustomerGroup::query()->where('code', 'RESELLER')->first();
        $vipGroup = CustomerGroup::query()->where('code', 'VIP')->first();

        if ($companyType === null || $individualType === null || $standardGroup === null || $resellerGroup === null || $vipGroup === null) {
            throw new RuntimeException('Les seeders de types et de groupes clients doivent être exécutés avant CustomerSeeder.');
        }

        foreach ([
            [
                'customer_type_id' => $companyType->id,
                'customer_group_id' => $resellerGroup->id,
                'code' => 'CLI-0001',
                'name' => 'Épicerie Tsara',
                'legal_name' => 'Épicerie Tsara SARL',
                'nif' => 'NIF-TNR-0001',
                'phone' => '+261 20 22 000 01',
                'email' => 'contact@epicerie-tsara.example',
                'currency' => 'MGA',
                'description' => 'Client revendeur de produits alimentaires.',
            ],
            [
                'customer_type_id' => $individualType->id,
                'customer_group_id' => $standardGroup->id,
                'code' => 'CLI-0002',
                'name' => 'Miora Rakoto',
                'first_name' => 'Miora',
                'last_name' => 'Rakoto',
                'phone' => '+261 34 00 000 02',
                'email' => 'miora.rakoto@example.test',
                'currency' => 'MGA',
            ],
            [
                'customer_type_id' => $companyType->id,
                'customer_group_id' => $vipGroup->id,
                'code' => 'CLI-0003',
                'name' => 'Marché Central',
                'legal_name' => 'Marché Central Distribution SARL',
                'nif' => 'NIF-TNR-0003',
                'stat' => 'STAT-TNR-0003',
                'phone' => '+261 20 22 000 03',
                'email' => 'achats@marche-central.example',
                'currency' => 'MGA',
                'description' => 'Client grand compte.',
            ],
        ] as $attributes) {
            Customer::query()->firstOrCreate(
                ['code' => $attributes['code']],
                [...$attributes, 'is_active' => true],
            );
        }
    }
}
