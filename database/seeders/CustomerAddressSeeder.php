<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class CustomerAddressSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $addressesByCustomer = [
            'CLI-0001' => [
                ['label' => 'Siège', 'type' => 'HEAD_OFFICE', 'address' => 'Lot IVG 12, Analakely', 'city' => 'Antananarivo', 'district' => 'Analamanga', 'region' => 'Analamanga', 'postal_code' => '101', 'country' => 'Madagascar', 'is_primary' => true],
                ['label' => 'Entrepôt', 'type' => 'SHIPPING', 'address' => 'Zone industrielle Forello', 'city' => 'Tanjombato', 'district' => 'Atsimondrano', 'region' => 'Analamanga', 'postal_code' => '102', 'country' => 'Madagascar', 'is_primary' => false],
            ],
            'CLI-0002' => [
                ['label' => 'Domicile', 'type' => 'OTHER', 'address' => 'Rue Ravelojaona, Ankadifotsy', 'city' => 'Antananarivo', 'district' => 'Analamanga', 'region' => 'Analamanga', 'postal_code' => '101', 'country' => 'Madagascar', 'is_primary' => true],
            ],
            'CLI-0003' => [
                ['label' => 'Siège', 'type' => 'HEAD_OFFICE', 'address' => 'Avenue de l’Indépendance, Analakely', 'city' => 'Antananarivo', 'district' => 'Analamanga', 'region' => 'Analamanga', 'postal_code' => '101', 'country' => 'Madagascar', 'is_primary' => true],
            ],
        ];

        foreach ($addressesByCustomer as $customerCode => $addresses) {
            $customer = Customer::query()->where('code', $customerCode)->first();

            if ($customer === null) {
                throw new RuntimeException("Le client {$customerCode} doit exister avant CustomerAddressSeeder.");
            }

            foreach ($addresses as $attributes) {
                $customer->addresses()->updateOrCreate(
                    ['label' => $attributes['label'], 'type' => $attributes['type']],
                    [...$attributes, 'is_active' => true],
                );
            }
        }
    }
}
