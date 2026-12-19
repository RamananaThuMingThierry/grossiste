<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\SalesOrderLineType;
use App\Interfaces\DeliveryNoteManagementInterface;
use App\Models\Customer;
use App\Models\DeliveryNote;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class DeliveryNoteManagementService
{
    public function __construct(private DeliveryNoteManagementInterface $deliveryNoteRepository) {}

    /** @param array<string, mixed> $filters */
    public function deliveryNotes(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->deliveryNoteRepository->paginateDeliveryNotes($filters, $perPage);
    }

    /** @return array{customers: Collection, warehouses: Collection} */
    public function options(): array
    {
        return [
            'customers' => $this->deliveryNoteRepository->activeCustomers(),
            'warehouses' => $this->deliveryNoteRepository->activeWarehouses(),
        ];
    }

    public function searchProducts(string $search): Collection
    {
        return $this->deliveryNoteRepository->searchActiveProducts($search);
    }

    public function deliveryNote(string $encryptedId): DeliveryNote
    {
        $id = $this->decryptId($encryptedId, 'encrypted_id');

        return $this->deliveryNoteRepository->deliveryNoteById($id)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'Le bon de livraison sélectionné est introuvable.']);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, User $actor): DeliveryNote
    {
        $customer = $this->findActiveCustomer($data['customer_encrypted_id']);
        $warehouse = $this->findActiveWarehouse($data['warehouse_encrypted_id']);
        $items = $this->prepareItems($data['items']);

        return $this->deliveryNoteRepository->createDeliveryNote([
            'reference' => $this->newReference(),
            'customer_id' => $customer->getKey(),
            'warehouse_id' => $warehouse->getKey(),
            'delivery_date' => $data['delivery_date'],
            'status' => DocumentStatus::DRAFT,
            'delivery_address' => $data['delivery_address'] ?? null,
            'recipient_name' => $data['recipient_name'] ?? null,
            'external_reference' => $data['external_reference'] ?? null,
            'observations' => $data['observations'] ?? null,
            'created_by' => $actor->getKey(),
        ], $items);
    }

    /** @param array<string, mixed> $data */
    public function update(string $encryptedId, array $data): DeliveryNote
    {
        $deliveryNote = $this->deliveryNote($encryptedId);
        $customer = $this->findActiveCustomer($data['customer_encrypted_id']);
        $warehouse = $this->findActiveWarehouse($data['warehouse_encrypted_id']);
        $items = $this->prepareItems($data['items']);

        return DB::transaction(function () use ($deliveryNote, $data, $customer, $warehouse, $items): DeliveryNote {
            $lockedNote = $this->deliveryNoteRepository->lockDeliveryNoteById((int) $deliveryNote->getKey());

            if ($lockedNote === null || $lockedNote->status !== DocumentStatus::DRAFT) {
                throw ValidationException::withMessages(['status' => 'Seuls les bons de livraison en brouillon peuvent être modifiés.']);
            }

            return $this->deliveryNoteRepository->updateDeliveryNote($lockedNote, [
                'customer_id' => $customer->getKey(),
                'warehouse_id' => $warehouse->getKey(),
                'delivery_date' => $data['delivery_date'],
                'delivery_address' => $data['delivery_address'] ?? null,
                'recipient_name' => $data['recipient_name'] ?? null,
                'external_reference' => $data['external_reference'] ?? null,
                'observations' => $data['observations'] ?? null,
            ], $items);
        });
    }

    public function validateDeliveryNote(string $encryptedId, User $actor): DeliveryNote
    {
        $deliveryNote = $this->deliveryNote($encryptedId);

        return DB::transaction(function () use ($deliveryNote, $actor): DeliveryNote {
            $lockedNote = $this->deliveryNoteRepository->lockDeliveryNoteById((int) $deliveryNote->getKey());

            if ($lockedNote === null || $lockedNote->status !== DocumentStatus::DRAFT) {
                throw ValidationException::withMessages(['status' => 'Seul un bon de livraison en brouillon peut être validé.']);
            }

            return $this->deliveryNoteRepository->updateDeliveryNoteStatus($lockedNote, [
                'status' => DocumentStatus::VALIDATED,
                'validated_by' => $actor->getKey(),
                'validated_at' => now(),
            ]);
        });
    }

    public function cancel(string $encryptedId): DeliveryNote
    {
        $deliveryNote = $this->deliveryNote($encryptedId);

        return DB::transaction(function () use ($deliveryNote): DeliveryNote {
            $lockedNote = $this->deliveryNoteRepository->lockDeliveryNoteById((int) $deliveryNote->getKey());

            if ($lockedNote === null || in_array($lockedNote->status, [DocumentStatus::CLOSED, DocumentStatus::CANCELLED], true)) {
                throw ValidationException::withMessages(['status' => 'Ce bon de livraison ne peut plus être annulé.']);
            }

            return $this->deliveryNoteRepository->updateDeliveryNoteStatus($lockedNote, [
                'status' => DocumentStatus::CANCELLED,
            ]);
        });
    }

    private function findActiveCustomer(string $encryptedId): Customer
    {
        $customerId = $this->decryptId($encryptedId, 'customer_encrypted_id');

        return $this->deliveryNoteRepository->activeCustomerById($customerId)
            ?? throw ValidationException::withMessages(['customer_encrypted_id' => 'Le client sélectionné est introuvable ou inactif.']);
    }

    private function findActiveWarehouse(string $encryptedId): Warehouse
    {
        $warehouseId = $this->decryptId($encryptedId, 'warehouse_encrypted_id');

        return $this->deliveryNoteRepository->activeWarehouseById($warehouseId)
            ?? throw ValidationException::withMessages(['warehouse_encrypted_id' => 'Le dépôt sélectionné est introuvable ou inactif.']);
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

    /** @param list<array<string, mixed>> $items
     * @return list<array<string, mixed>>
     */
    private function prepareItems(array $items): array
    {
        $preparedItems = [];

        foreach ($items as $item) {
            $lineType = SalesOrderLineType::from($item['line_type']);
            $quantity = (float) $item['document_quantity'];
            $productId = null;
            $productUnitId = null;
            $conversionFactor = 1.0;
            $productName = $item['product_name'] ?? null;
            $itemReference = $item['item_reference'] ?? null;
            $documentUnit = $item['document_unit'] ?? null;
            $productEncryptedId = $item['product_encrypted_id'] ?? null;
            $unitEncryptedId = $item['product_unit_encrypted_id'] ?? null;

            if ($productEncryptedId !== null || $unitEncryptedId !== null) {
                if ($lineType !== SalesOrderLineType::Product || $productEncryptedId === null || $unitEncryptedId === null) {
                    throw ValidationException::withMessages(['items' => 'Sélectionnez le produit et son unité pour chaque ligne catalogue.']);
                }

                $selectedProductId = $this->decryptId($productEncryptedId, 'items');
                $selectedUnitId = $this->decryptId($unitEncryptedId, 'items');
                $product = $this->deliveryNoteRepository->activeProductById($selectedProductId);
                $productUnit = $this->deliveryNoteRepository->activeProductUnit($selectedProductId, $selectedUnitId);

                if ($product === null || $productUnit === null) {
                    throw ValidationException::withMessages(['items' => 'Le produit ou son unité sélectionnée est introuvable ou inactif.']);
                }

                $productId = (int) $product->getKey();
                $productUnitId = (int) $productUnit->getKey();
                $conversionFactor = (float) $productUnit->conversion_factor;
                $productName = $product->name;
                $itemReference = $product->reference ?: $product->code;
                $documentUnit = $productUnit->name ?: $productUnit->unit?->name ?: $productUnit->unit?->symbol ?: $productUnit->code;
            }

            $preparedItems[] = [
                'line_type' => $lineType->value,
                'product_id' => $productId,
                'product_unit_id' => $productUnitId,
                'item_reference' => $itemReference,
                'product_name' => $productName,
                'description' => trim($item['description']),
                'document_unit' => $documentUnit,
                'conversion_factor' => number_format($conversionFactor, 6, '.', ''),
                'document_quantity' => number_format($quantity, 6, '.', ''),
                'base_quantity' => number_format($quantity * $conversionFactor, 6, '.', ''),
                'observations' => $item['observations'] ?? null,
            ];
        }

        return $preparedItems;
    }

    private function newReference(): string
    {
        do {
            $reference = 'BL-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while ($this->deliveryNoteRepository->referenceExists($reference));

        return $reference;
    }
}
