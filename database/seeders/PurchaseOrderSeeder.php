<?php

namespace Database\Seeders;

use App\Enums\PurchaseOrderStatus;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PurchaseOrderSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $user = User::query()->orderBy('id')->first();
        $supplier = Supplier::withTrashed()->firstOrCreate(
            ['code' => 'SUP-DEMO-001'],
            [
                'name' => 'Fournisseur de démonstration',
                'legal_name' => 'Fournisseur de démonstration',
                'type' => 'COMPANY',
                'currency' => 'MGA',
                'is_active' => true,
                'created_by' => $user?->id,
            ],
        );

        if ($supplier->trashed()) {
            $supplier->restore();
        }

        $warehouse = Warehouse::query()
            ->where('is_active', true)
            ->orderByDesc('is_main')
            ->orderBy('id')
            ->first();

        if ($user === null || $warehouse === null) {
            return;
        }

        $purchaseOrder = PurchaseOrder::query()->firstOrCreate(
            ['reference' => 'PO-DEMO-0001'],
            [
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouse->id,
                'external_reference' => 'DEMO-0001',
                'order_date' => now()->toDateString(),
                'status' => PurchaseOrderStatus::DRAFT,
                'currency' => $supplier->currency ?: 'MGA',
                'document_total' => '1275000.00',
                'notes' => 'Bon de commande de démonstration.',
                'created_by' => $user->id,
            ],
        );

        if ($purchaseOrder->items()->exists()) {
            return;
        }

        $purchaseOrder->items()->createMany([
            [
                'line_type' => 'SERVICE',
                'item_reference' => 'DEMO-ARTICLE-001',
                'description' => 'Articles de démonstration',
                'document_unit' => 'Carton',
                'document_quantity' => 100,
                'document_unit_cost' => '12500.00',
                'document_amount' => '1250000.00',
            ],
            [
                'line_type' => 'SERVICE',
                'item_reference' => 'DEMO-SERVICE-001',
                'description' => 'Frais de livraison',
                'document_unit' => 'Forfait',
                'document_quantity' => 1,
                'document_unit_cost' => '25000.00',
                'document_amount' => '25000.00',
            ],
        ]);
    }
}
