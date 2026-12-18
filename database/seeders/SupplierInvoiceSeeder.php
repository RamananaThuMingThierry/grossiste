<?php

namespace Database\Seeders;

use App\Enums\SupplierInvoiceStatus;
use App\Models\PurchaseOrder;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Database\Seeder;

class SupplierInvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $administrator = User::query()->where('matricule', 'USR-0001')->first();
        $purchaseOrder = PurchaseOrder::query()
            ->where('reference', 'PO-DEMO-0001')
            ->first();

        if ($administrator === null || $purchaseOrder === null) {
            return;
        }

        $supplierInvoice = SupplierInvoice::query()->firstOrCreate(
            ['reference' => 'SINV-DEMO-0001'],
            [
                'supplier_id' => $purchaseOrder->supplier_id,
                'purchase_order_id' => $purchaseOrder->id,
                'invoice_number' => 'SUP-DEMO-FACT-0001',
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'currency' => $purchaseOrder->currency,
                'subtotal' => '1275000.00',
                'discount_amount' => '0.00',
                'tax_amount' => '0.00',
                'total_amount' => '1275000.00',
                'status' => SupplierInvoiceStatus::Draft,
                'notes' => 'Facture fournisseur de démonstration.',
                'created_by' => $administrator->id,
            ],
        );

        if ($supplierInvoice->items()->exists()) {
            return;
        }

        $supplierInvoice->items()->createMany([
            [
                'description' => 'Articles de démonstration',
                'accounting_reference' => 'DEMO-ARTICLE-001',
                'quantity' => '1.000000',
                'unit_price' => '1250000.00',
                'subtotal' => '1250000.00',
                'discount_amount' => '0.00',
                'tax_rate' => '0.00',
                'tax_amount' => '0.00',
                'total_amount' => '1250000.00',
            ],
            [
                'description' => 'Frais de livraison',
                'accounting_reference' => 'DEMO-SERVICE-001',
                'quantity' => '1.000000',
                'unit_price' => '25000.00',
                'subtotal' => '25000.00',
                'discount_amount' => '0.00',
                'tax_rate' => '0.00',
                'tax_amount' => '0.00',
                'total_amount' => '25000.00',
            ],
        ]);
    }
}
