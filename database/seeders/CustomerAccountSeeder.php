<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class CustomerAccountSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        foreach (['CLI-0001', 'CLI-0002'] as $customerCode) {
            $customer = Customer::query()->where('code', $customerCode)->first();

            if ($customer === null) {
                throw new RuntimeException("Le client {$customerCode} doit exister avant CustomerAccountSeeder.");
            }

            $customer->accounts()->firstOrCreate(
                ['currency' => 'MGA'],
                ['balance' => 0, 'is_active' => true],
            );
        }
    }
}
