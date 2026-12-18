<?php

namespace App\Services;

use App\Interfaces\SupplierDocumentManagementInterface;
use App\Interfaces\SupplierManagementInterface;
use App\Models\Supplier;
use App\Models\SupplierDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class SupplierDocumentManagementService
{
    public function __construct(
        private SupplierDocumentManagementInterface $documentRepository,
        private SupplierManagementInterface $supplierRepository,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(string $encryptedSupplierId, array $data, int $actorId): SupplierDocument
    {
        $supplier = $this->findSupplier($encryptedSupplierId);
        $file = $data['file'];
        $path = $file->store('supplier-documents/'.$supplier->getKey(), 'local');

        if (! is_string($path)) {
            throw new RuntimeException('Le fichier du document fournisseur n’a pas pu être stocké.');
        }

        try {
            return DB::transaction(fn (): SupplierDocument => $this->documentRepository->createSupplierDocument(
                $supplier,
                [...$this->metadata($data), ...$this->fileAttributes($file, $path), 'uploaded_by' => $actorId],
            ));
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    /** @param array<string, mixed> $data */
    public function update(string $encryptedSupplierId, string $encryptedDocumentId, array $data): SupplierDocument
    {
        $supplier = $this->findSupplier($encryptedSupplierId);
        $document = $this->findDocument($supplier, $encryptedDocumentId);
        $oldDisk = $document->disk;
        $oldPath = $document->path;
        $attributes = $this->metadata($data);
        $newPath = null;

        if (($data['file'] ?? null) instanceof UploadedFile) {
            $newPath = $data['file']->store('supplier-documents/'.$supplier->getKey(), 'local');

            if (! is_string($newPath)) {
                throw new RuntimeException('Le fichier du document fournisseur n’a pas pu être stocké.');
            }

            $attributes = [...$attributes, ...$this->fileAttributes($data['file'], $newPath)];
        }

        try {
            $updatedDocument = DB::transaction(fn (): SupplierDocument => $this->documentRepository->updateSupplierDocument($document, $attributes));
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

    public function delete(string $encryptedSupplierId, string $encryptedDocumentId): void
    {
        $supplier = $this->findSupplier($encryptedSupplierId);
        $document = $this->findDocument($supplier, $encryptedDocumentId);

        DB::transaction(fn () => $this->documentRepository->deleteSupplierDocument($document));
        Storage::disk($document->disk)->delete($document->path);
    }

    public function findForDownload(string $encryptedSupplierId, string $encryptedDocumentId): SupplierDocument
    {
        $supplier = $this->findSupplier($encryptedSupplierId);
        $document = $this->findDocument($supplier, $encryptedDocumentId);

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
            'type' => $data['type'],
            'name' => trim($data['name']),
            'reference' => $data['reference'] ?? null,
            'issued_at' => $data['issued_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    /** @return array<string, mixed> */
    private function fileAttributes(UploadedFile $file, string $path): array
    {
        return [
            'path' => $path,
            'disk' => 'local',
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ];
    }

    private function findSupplier(string $encryptedSupplierId): Supplier
    {
        $supplierId = $this->decryptId($encryptedSupplierId, 'supplier_encrypted_id');

        return $this->supplierRepository->supplierById($supplierId)
            ?? throw ValidationException::withMessages(['supplier_encrypted_id' => 'Le fournisseur sélectionné est introuvable.']);
    }

    private function findDocument(Supplier $supplier, string $encryptedDocumentId): SupplierDocument
    {
        $documentId = $this->decryptId($encryptedDocumentId, 'document_encrypted_id');

        return $this->documentRepository->documentForSupplier($supplier, $documentId)
            ?? throw ValidationException::withMessages(['document_encrypted_id' => 'Le document est introuvable pour ce fournisseur.']);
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
