<?php

namespace App\Interfaces;

use App\Models\Supplier;
use App\Models\SupplierDocument;

interface SupplierDocumentManagementInterface
{
    public function documentForSupplier(Supplier $supplier, int $documentId): ?SupplierDocument;

    /** @param array<string, mixed> $attributes */
    public function createSupplierDocument(Supplier $supplier, array $attributes): SupplierDocument;

    /** @param array<string, mixed> $attributes */
    public function updateSupplierDocument(SupplierDocument $document, array $attributes): SupplierDocument;

    public function deleteSupplierDocument(SupplierDocument $document): void;
}
