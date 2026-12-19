<?php

namespace Database\Seeders;

use App\Enums\DocumentStatus;
use App\Models\Customer;
use App\Models\DeliveryNote;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DeliveryNoteSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customer = Customer::query()->where('code', 'CLI-0001')->first();
        $warehouse = Warehouse::query()->where('is_active', true)->orderByDesc('is_main')->orderBy('id')->first();
        $user = User::query()->where('matricule', 'USR-0001')->first();
        $product = Product::query()->where('code', 'DEMO-RIZ-5KG')->first();

        if ($customer === null || $warehouse === null || $user === null || $product === null) {
            throw new RuntimeException('CustomerSeeder, WarehouseSeeder, UserSeeder et ProductSeeder doivent être exécutés avant DeliveryNoteSeeder.');
        }

        $productUnit = $product->productUnits()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->first();
        $quantity = 3.0;
        $conversionFactor = (float) ($productUnit?->conversion_factor ?? 1);

        $deliveryNote = DeliveryNote::query()->firstOrCreate(
            ['reference' => 'BL-DEMO-0001'],
            [
                'customer_id' => $customer->getKey(),
                'warehouse_id' => $warehouse->getKey(),
                'delivery_date' => now()->toDateString(),
                'status' => DocumentStatus::DRAFT,
                'delivery_address' => 'Adresse de livraison de démonstration',
                'recipient_name' => $customer->name,
                'external_reference' => 'CLI-LIVRAISON-001',
                'observations' => 'Bon de livraison de démonstration.',
                'created_by' => $user->getKey(),
            ],
        );

        if ($deliveryNote->items()->exists()) {
            return;
        }

        $deliveryNote->items()->create([
            'line_type' => 'PRODUCT',
            'product_id' => $product->getKey(),
            'product_unit_id' => $productUnit?->getKey(),
            'item_reference' => $product->reference ?: $product->code,
            'product_name' => $product->name,
            'description' => $product->name,
            'document_unit' => $productUnit?->name ?: $productUnit?->unit?->name ?: $product->baseUnit?->symbol ?: $product->baseUnit?->name,
            'conversion_factor' => number_format($conversionFactor, 6, '.', ''),
            'document_quantity' => number_format($quantity, 6, '.', ''),
            'base_quantity' => number_format($quantity * $conversionFactor, 6, '.', ''),
            'observations' => 'Ligne de démonstration.',
        ]);
    }
}
