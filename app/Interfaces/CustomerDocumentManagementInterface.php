<?php

namespace App\Interfaces;

use App\Models\Customer;
use App\Models\CustomerDocument;

interface CustomerDocumentManagementInterface
{
    public function documentForCustomer(Customer $customer, int $documentId): ?CustomerDocument;

    /** @param array<string, mixed> $attributes */
    public function createCustomerDocument(Customer $customer, array $attributes): CustomerDocument;

    /** @param array<string, mixed> $attributes */
    public function updateCustomerDocument(CustomerDocument $document, array $attributes): CustomerDocument;

    public function deleteCustomerDocument(CustomerDocument $document): void;
}
