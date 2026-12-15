<?php

namespace Database\Seeders;

use App\Models\DepositLedger;
use App\Models\Packaging;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class PackagingDepositLedgerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Le seeder du registre des consignes ne peut pas être exécuté en production.');
        }

        $administrator = User::query()
            ->where('matricule', 'USR-0001')
            ->firstOrFail();

        Packaging::query()
            ->where('is_active', true)
            ->where('is_deposit_required', true)
            ->where('deposit_amount', '>', 0)
            ->whereIn('code', [
                'BOTTLE_GLASS_1L',
                'JAR_GLASS_500G',
                'CRATE_24_BOTTLES',
                'PALLET_EURO',
            ])
            ->orderBy('id')
            ->get(['id', 'deposit_amount'])
            ->each(function (Packaging $packaging) use ($administrator): void {
                $currentAmount = (int) round((float) $packaging->deposit_amount * 100);
                $previousAmount = max(0, $currentAmount - 5);
                $firstEffectiveAt = now()->subMonths(6);
                $secondEffectiveAt = now()->subMonths(3);

                if ($previousAmount > 0) {
                    DepositLedger::query()->firstOrCreate(
                        [
                            'packaging_id' => $packaging->id,
                            'reason' => 'Démo : valeur initiale de la consigne',
                        ],
                        [
                            'previous_amount' => '0.00',
                            'new_amount' => number_format($previousAmount / 100, 2, '.', ''),
                            'effective_at' => $firstEffectiveAt,
                            'changed_by' => $administrator->id,
                        ],
                    );
                }

                DepositLedger::query()->firstOrCreate(
                    [
                        'packaging_id' => $packaging->id,
                        'reason' => 'Démo : révision du montant de la consigne',
                    ],
                    [
                        'previous_amount' => number_format($previousAmount / 100, 2, '.', ''),
                        'new_amount' => $packaging->deposit_amount,
                        'effective_at' => $secondEffectiveAt,
                        'changed_by' => $administrator->id,
                    ],
                );
            });
    }
}
