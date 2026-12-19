<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\CustomerAccountMovement;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class CustomerAccountMovementSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $creator = User::query()->where('matricule', 'USR-0001')->first();

        if ($creator === null) {
            throw new RuntimeException('UserSeeder doit être exécuté avant CustomerAccountMovementSeeder.');
        }

        $movementsByCustomer = [
            'CLI-0001' => [
                ['reference' => 'CUS-SEED-CLI0001-01', 'type' => 'OPENING_BALANCE', 'debit' => '125000.00', 'credit' => '0.00', 'balance_before' => '0.00', 'balance_after' => '125000.00', 'occurred_at' => '2026-01-01 08:00:00', 'description' => 'Solde initial de démonstration.'],
                ['reference' => 'CUS-SEED-CLI0001-02', 'type' => 'PAYMENT', 'debit' => '0.00', 'credit' => '25000.00', 'balance_before' => '125000.00', 'balance_after' => '100000.00', 'occurred_at' => '2026-02-01 10:00:00', 'description' => 'Paiement de démonstration.'],
            ],
            'CLI-0002' => [
                ['reference' => 'CUS-SEED-CLI0002-01', 'type' => 'OPENING_BALANCE', 'debit' => '45000.00', 'credit' => '0.00', 'balance_before' => '0.00', 'balance_after' => '45000.00', 'occurred_at' => '2026-01-01 08:00:00', 'description' => 'Solde initial de démonstration.'],
            ],
        ];

        foreach ($movementsByCustomer as $customerCode => $movements) {
            $customer = Customer::query()->where('code', $customerCode)->first();

            if ($customer === null) {
                throw new RuntimeException("Le client {$customerCode} doit exister avant CustomerAccountMovementSeeder.");
            }

            $account = $customer->accounts()->where('currency', 'MGA')->first();

            if ($account === null) {
                throw new RuntimeException("Le compte MGA du client {$customerCode} doit exister avant CustomerAccountMovementSeeder.");
            }

            foreach ($movements as $attributes) {
                $movement = CustomerAccountMovement::query()->firstOrCreate(
                    ['reference' => $attributes['reference']],
                    [
                        'customer_account_id' => $account->getKey(),
                        'type' => $attributes['type'],
                        'debit' => $attributes['debit'],
                        'credit' => $attributes['credit'],
                        'balance_before' => $attributes['balance_before'],
                        'balance_after' => $attributes['balance_after'],
                        'description' => $attributes['description'],
                        'occurred_at' => $attributes['occurred_at'],
                        'created_by' => $creator->getKey(),
                    ],
                );

                if ($movement->wasRecentlyCreated) {
                    $account->update(['balance' => $attributes['balance_after'], 'last_movement_at' => $attributes['occurred_at']]);
                }
            }
        }
    }
}
