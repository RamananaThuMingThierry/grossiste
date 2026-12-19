<?php

namespace Database\Seeders;

use App\Enums\SalesOrderStatus;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class SalesOrderSeeder extends Seeder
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

        if ($customer === null || $warehouse === null || $user === null) {
            throw new RuntimeException('CustomerSeeder, WarehouseSeeder et UserSeeder doivent être exécutés avant SalesOrderSeeder.');
        }

        $order = SalesOrder::query()->firstOrCreate(
            ['reference' => 'SO-DEMO-0001'],
            [
                'customer_id' => $customer->getKey(),
                'warehouse_id' => $warehouse->getKey(),
                'external_reference' => 'CLI-COMMANDE-001',
                'order_date' => now()->toDateString(),
                'expected_delivery_date' => now()->addDays(7)->toDateString(),
                'status' => SalesOrderStatus::Draft,
                'currency' => $customer->currency ?: 'MGA',
                'subtotal' => '200000.00',
                'discount_amount' => '0.00',
                'tax_amount' => '20000.00',
                'shipping_amount' => '5000.00',
                'total_amount' => '225000.00',
                'notes' => 'Commande client de démonstration.',
                'created_by' => $user->getKey(),
            ],
        );

        if ($order->items()->exists()) {
            return;
        }

        $order->items()->createMany([
            [
                'line_type' => 'PRODUCT',
                'item_reference' => 'DEMO-PROD-001',
                'product_name' => 'Produit de démonstration',
                'description' => 'Lot de produits de démonstration',
                'document_unit' => 'Carton',
                'document_quantity' => '10.000000',
                'document_unit_price' => '15000.00',
                'subtotal' => '150000.00',
                'discount_amount' => '0.00',
                'tax_rate' => '10.00',
                'tax_amount' => '15000.00',
                'total_amount' => '165000.00',
            ],
            [
                'line_type' => 'SERVICE',
                'item_reference' => 'DEMO-SERVICE-001',
                'product_name' => null,
                'description' => 'Prestation de livraison',
                'document_unit' => 'Forfait',
                'document_quantity' => '1.000000',
                'document_unit_price' => '50000.00',
                'subtotal' => '50000.00',
                'discount_amount' => '0.00',
                'tax_rate' => '10.00',
                'tax_amount' => '5000.00',
                'total_amount' => '55000.00',
            ],
        ]);
    }
}
