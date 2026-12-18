<?php

namespace App\Repositories;

use App\Interfaces\SupplierDocumentManagementInterface;
use App\Models\Supplier;
use App\Models\SupplierDocument;

class SupplierDocumentManagementRepository implements SupplierDocumentManagementInterface
{
    public function documentForSupplier(Supplier $supplier, int $documentId): ?SupplierDocument
    {
        return $supplier->documents()->find($documentId);
    }

    /** @param array<string, mixed> $attributes */
    public function createSupplierDocument(Supplier $supplier, array $attributes): SupplierDocument
    {
        return $supplier->documents()->create($attributes);
    }

    /** @param array<string, mixed> $attributes */
    public function updateSupplierDocument(SupplierDocument $document, array $attributes): SupplierDocument
    {
        $document->fill($attributes)->save();

        return $document->refresh();
    }

    public function deleteSupplierDocument(SupplierDocument $document): void
    {
        $document->delete();
    }
}
