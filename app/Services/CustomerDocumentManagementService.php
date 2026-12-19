<?php

namespace App\Services;

use App\Interfaces\CustomerDocumentManagementInterface;
use App\Interfaces\CustomerManagementInterface;
use App\Models\Customer;
use App\Models\CustomerDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class CustomerDocumentManagementService
{
    public function __construct(
        private CustomerDocumentManagementInterface $documentRepository,
        private CustomerManagementInterface $customerRepository,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(string $encryptedCustomerId, array $data, int $actorId): CustomerDocument
    {
        $customer = $this->findCustomer($encryptedCustomerId);
        $file = $data['file'];
        $path = $file->store('customer-documents/'.$customer->getKey(), 'local');

        if (! is_string($path)) {
            throw new RuntimeException('Le fichier du document client n’a pas pu être stocké.');
        }

        try {
            return DB::transaction(fn (): CustomerDocument => $this->documentRepository->createCustomerDocument(
                $customer,
                [...$this->metadata($data), ...$this->fileAttributes($file, $path), 'uploaded_by' => $actorId],
            ));
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    /** @param array<string, mixed> $data */
    public function update(string $encryptedCustomerId, string $encryptedDocumentId, array $data): CustomerDocument
    {
        $customer = $this->findCustomer($encryptedCustomerId);
        $document = $this->findDocument($customer, $encryptedDocumentId);
        $oldDisk = $document->disk;
        $oldPath = $document->path;
        $attributes = $this->metadata($data);
        $newPath = null;

        if (($data['file'] ?? null) instanceof UploadedFile) {
            $newPath = $data['file']->store('customer-documents/'.$customer->getKey(), 'local');

            if (! is_string($newPath)) {
                throw new RuntimeException('Le fichier du document client n’a pas pu être stocké.');
            }

            $attributes = [...$attributes, ...$this->fileAttributes($data['file'], $newPath)];
        }

        try {
            $updatedDocument = DB::transaction(fn (): CustomerDocument => $this->documentRepository->updateCustomerDocument($document, $attributes));
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('local')->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath !== null) {
            Storage::disk($oldDisk)->delete($oldPath);
        }

        return $updatedDocument;
    }

    public function delete(string $encryptedCustomerId, string $encryptedDocumentId): void
    {
        $customer = $this->findCustomer($encryptedCustomerId);
        $document = $this->findDocument($customer, $encryptedDocumentId);

        DB::transaction(fn () => $this->documentRepository->deleteCustomerDocument($document));
        Storage::disk($document->disk)->delete($document->path);
    }

    public function findForDownload(string $encryptedCustomerId, string $encryptedDocumentId): CustomerDocument
    {
        $document = $this->findDocument($this->findCustomer($encryptedCustomerId), $encryptedDocumentId);

        if (! Storage::disk($document->disk)->exists($document->path)) {
            throw ValidationException::withMessages(['document_encrypted_id' => 'Le fichier du document est introuvable.']);
        }

        return $document;
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function metadata(array $data): array
    {
        return [
            'type' => $data['type'], 'name' => trim($data['name']), 'reference' => $data['reference'] ?? null,
            'issued_at' => $data['issued_at'] ?? null, 'expires_at' => $data['expires_at'] ?? null, 'notes' => $data['notes'] ?? null,
        ];
    }

    /** @return array<string, mixed> */
    private function fileAttributes(UploadedFile $file, string $path): array
    {
        return ['path' => $path, 'disk' => 'local', 'original_name' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(), 'size' => $file->getSize()];
    }

    private function findCustomer(string $encryptedCustomerId): Customer
    {
        $customerId = $this->decryptId($encryptedCustomerId, 'customer_encrypted_id');

        return $this->customerRepository->customerById($customerId)
            ?? throw ValidationException::withMessages(['customer_encrypted_id' => 'Le client sélectionné est introuvable.']);
    }

    private function findDocument(Customer $customer, string $encryptedDocumentId): CustomerDocument
    {
        $documentId = $this->decryptId($encryptedDocumentId, 'document_encrypted_id');

        return $this->documentRepository->documentForCustomer($customer, $documentId)
            ?? throw ValidationException::withMessages(['document_encrypted_id' => 'Le document est introuvable pour ce client.']);
    }

    private function decryptId(string $encryptedId, string $field): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        return (int) $id;
    }
}
