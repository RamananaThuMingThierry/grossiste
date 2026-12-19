<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\CustomerDocument;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CustomerDocumentSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $uploader = User::query()->where('matricule', 'USR-0001')->first();

        if ($uploader === null) {
            throw new RuntimeException('UserSeeder doit être exécuté avant CustomerDocumentSeeder.');
        }

        $documentsByCustomer = [
            'CLI-0001' => [
                ['type' => 'CONTRACT', 'name' => 'Contrat de distribution', 'reference' => 'CTR-CLI-0001', 'issued_at' => '2026-01-15', 'expires_at' => '2027-01-14', 'notes' => 'Contrat de démonstration.'],
            ],
            'CLI-0003' => [
                ['type' => 'TAX_CERTIFICATE', 'name' => 'Attestation fiscale', 'reference' => 'FISC-CLI-0003', 'issued_at' => '2026-02-01', 'expires_at' => '2027-01-31', 'notes' => 'Document de démonstration.'],
            ],
        ];

        foreach ($documentsByCustomer as $customerCode => $documents) {
            $customer = Customer::query()->where('code', $customerCode)->first();

            if ($customer === null) {
                throw new RuntimeException("Le client {$customerCode} doit exister avant CustomerDocumentSeeder.");
            }

            foreach ($documents as $attributes) {
                $fileName = strtolower($attributes['reference']).'.txt';
                $path = 'customer-documents/'.$customer->getKey().'/'.$fileName;
                Storage::disk('local')->put($path, "Fichier de démonstration pour {$attributes['name']}.");

                CustomerDocument::query()->updateOrCreate(
                    ['customer_id' => $customer->getKey(), 'reference' => $attributes['reference']],
                    [...$attributes, 'path' => $path, 'disk' => 'local', 'original_name' => $fileName, 'mime_type' => 'text/plain', 'size' => Storage::disk('local')->size($path), 'uploaded_by' => $uploader->getKey()],
                );
            }
        }
    }
}
