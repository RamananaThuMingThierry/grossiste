<?php

namespace App\Repositories;

use App\Interfaces\CustomerDocumentManagementInterface;
use App\Models\Customer;
use App\Models\CustomerDocument;

class CustomerDocumentManagementRepository implements CustomerDocumentManagementInterface
{
    public function documentForCustomer(Customer $customer, int $documentId): ?CustomerDocument
    {
        return $customer->documents()->find($documentId);
    }

    public function createCustomerDocument(Customer $customer, array $attributes): CustomerDocument
    {
        return $customer->documents()->create($attributes);
    }

    public function updateCustomerDocument(CustomerDocument $document, array $attributes): CustomerDocument
    {
        $document->fill($attributes)->save();

        return $document->refresh();
    }

    public function deleteCustomerDocument(CustomerDocument $document): void
    {
        $document->delete();
    }
}
