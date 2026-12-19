<?php

namespace Database\Seeders;

use App\Enums\CustomerInvoiceStatus;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerInvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $customer = Customer::query()->where('is_active', true)->first();
        $actor = User::query()->where('matricule', 'USR-0001')->first() ?? User::query()->first();
        if ($customer === null || $actor === null) {
            return;
        }

        $invoice = CustomerInvoice::query()->firstOrCreate(['reference' => 'CINV-DEMO-0001'], [
            'invoice_number' => 'CLI-DEMO-FACT-0001', 'customer_id' => $customer->id, 'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(), 'customer_name' => $customer->name, 'customer_nif' => $customer->nif,
            'customer_stat' => $customer->stat, 'currency' => $customer->currency ?: 'MGA', 'subtotal' => '100000.00',
            'discount_amount' => '0.00', 'tax_amount' => '0.00', 'shipping_amount' => '0.00', 'total_amount' => '100000.00',
            'status' => CustomerInvoiceStatus::Draft, 'notes' => 'Facture client de démonstration.', 'created_by' => $actor->id,
        ]);

        if (! $invoice->items()->exists()) {
            $product = Product::query()->where('is_active', true)->first();
            $unit = $product?->productUnits()->where('is_active', true)->first();
            $invoice->items()->create(['line_type' => $product === null ? 'SERVICE' : 'PRODUCT', 'product_id' => $product?->id, 'product_unit_id' => $unit?->id, 'product_name' => $product?->name, 'item_reference' => $product?->reference, 'description' => $product?->name ?? 'Prestation de démonstration', 'document_unit' => $unit?->unit?->name, 'conversion_factor' => $unit?->conversion_factor ?? 1, 'document_quantity' => '1.000000', 'base_quantity' => $unit?->conversion_factor ?? null, 'document_unit_price' => '100000.00', 'subtotal' => '100000.00', 'discount_amount' => '0.00', 'tax_rate' => '0.00', 'tax_amount' => '0.00', 'total_amount' => '100000.00']);
        }
    }
}
