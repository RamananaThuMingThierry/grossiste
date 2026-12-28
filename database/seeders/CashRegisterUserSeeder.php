<?php

namespace Database\Seeders;

use App\Models\CashRegister;
use App\Models\CashRegisterUser;
use App\Models\User;
use Illuminate\Database\Seeder;

class CashRegisterUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $administrator = User::query()->where('matricule', 'USR-0001')->firstOrFail();

        foreach (['CAISSE-001', 'CAISSE-002'] as $registerCode) {
            $cashRegister = CashRegister::query()->where('code', $registerCode)->firstOrFail();

            CashRegisterUser::query()->firstOrCreate(
                [
                    'cash_register_id' => $cashRegister->id,
                    'user_id' => $administrator->id,
                ],
                [
                    'is_active' => true,
                    'assigned_by' => $administrator->id,
                    'assigned_at' => now(),
                ],
            );
        }

        $cashier = User::query()->where('matricule', 'USR-0004')->first();
        $cashRegister = CashRegister::query()->where('code', 'CAISSE-001')->first();

        if ($cashier !== null && $cashRegister !== null) {
            CashRegisterUser::query()->firstOrCreate(
                ['cash_register_id' => $cashRegister->id, 'user_id' => $cashier->id],
                ['is_active' => true, 'assigned_by' => $administrator->id, 'assigned_at' => now()],
            );
        }
    }
}
