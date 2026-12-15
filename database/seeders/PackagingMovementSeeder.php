<?php

namespace Database\Seeders;

use App\Enums\PackagingCondition;
use App\Enums\PackagingMovementType;
use App\Models\PackagingMovement;
use App\Models\PackagingStock;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

class PackagingMovementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $administrator = User::query()
            ->where('matricule', 'USR-0001')
            ->firstOrFail();

        PackagingStock::query()
            ->with(['warehouse', 'packaging'])
            ->whereHas('warehouse', fn (Builder $query) => $query->where('is_active', true))
            ->whereHas('packaging', fn (Builder $query) => $query->where('is_active', true))
            ->orderBy('id')
            ->get()
            ->each(function (PackagingStock $stock) use ($administrator): void {
                $openingBalances = [
                    [PackagingCondition::FULL, $stock->full_quantity, 'F'],
                    [PackagingCondition::EMPTY, $stock->empty_quantity, 'E'],
                    [PackagingCondition::DAMAGED, $stock->damaged_quantity, 'D'],
                ];

                foreach ($openingBalances as [$condition, $quantity, $conditionCode]) {
                    if ($quantity === 0) {
                        continue;
                    }

                    $reference = sprintf('I-%d-%d-%s', $stock->warehouse_id, $stock->packaging_id, $conditionCode);

                    PackagingMovement::query()->firstOrCreate(
                        ['reference' => $reference],
                        [
                            'warehouse_id' => $stock->warehouse_id,
                            'packaging_id' => $stock->packaging_id,
                            'type' => PackagingMovementType::OPENING_BALANCE->value,
                            'condition' => $condition->value,
                            'quantity' => $quantity,
                            'document_reference' => sprintf('STOCK-INIT-%d-%d', $stock->warehouse_id, $stock->packaging_id),
                            'reason' => 'Reprise du stock initial de démonstration.',
                            'created_by' => $administrator->id,
                            'occurred_at' => $stock->last_counted_at ?? now(),
                        ],
                    );
                }
            });
    }
}
