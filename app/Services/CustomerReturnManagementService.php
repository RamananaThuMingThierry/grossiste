<?php

namespace App\Services;

use App\Enums\CustomerReturnStatus;
use App\Interfaces\CustomerReturnManagementInterface;
use App\Models\CustomerReturn;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerReturnManagementService
{
    public function __construct(private CustomerReturnManagementInterface $repository) {}

    public function returns(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->repository->paginateReturns($filters, $perPage);
    }

    public function customerReturn(string $encryptedId): CustomerReturn
    {
        return $this->repository->returnById($this->decryptId($encryptedId)) ?? throw ValidationException::withMessages(['encrypted_id' => 'Le retour client est introuvable.']);
    }

    public function options(): Collection
    {
        return $this->repository->validatedDeliveryNotes()->map(function (DeliveryNote $note): ?array {
            $items = $note->items->map(function (DeliveryNoteItem $item): ?array {
                $conversionFactor = (float) ($item->conversion_factor ?: 1);
                $delivered = (float) ($item->base_quantity ?? ((float) $item->document_quantity * $conversionFactor));
                $alreadyReturned = (float) $item->customerReturnItems->sum(fn ($returnItem): float => (float) $returnItem->document_quantity * $conversionFactor);
                $remaining = max(0, ($delivered - $alreadyReturned) / max($conversionFactor, 0.000001));
                if ($remaining <= 0) {
                    return null;
                }

                return ['delivery_note_item_encrypted_id' => $item->encrypted_id, 'product_name' => $item->product_name ?? $item->product?->name ?? $item->description, 'item_reference' => $item->item_reference, 'description' => $item->description, 'document_unit' => $item->document_unit ?? $item->productUnit?->unit?->name, 'conversion_factor' => $item->conversion_factor ?: '1.000000', 'delivered_quantity' => $item->document_quantity, 'remaining_quantity' => number_format($remaining, 6, '.', '')];
            })->filter()->values();
            if ($items->isEmpty()) {
                return null;
            }

            return ['encrypted_id' => $note->encrypted_id, 'reference' => $note->reference, 'customer' => $note->customer?->name, 'customer_code' => $note->customer?->code, 'warehouse' => $note->warehouse?->name, 'items' => $items];
        })->filter()->values();
    }

    public function create(array $data, User $actor): CustomerReturn
    {
        $note = $this->findDeliveryNote($data['delivery_note_encrypted_id']);
        $items = $this->prepareItems($note, $data['items']);

        return $this->repository->createReturn(['reference' => 'CRET-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)), 'customer_id' => $note->customer_id, 'warehouse_id' => $note->warehouse_id, 'delivery_note_id' => $note->id, 'return_date' => $data['return_date'], 'status' => CustomerReturnStatus::Draft, 'reason' => $data['reason'], 'notes' => $data['notes'] ?? null, 'created_by' => $actor->id], $items);
    }

    public function update(string $encryptedId, array $data): CustomerReturn
    {
        $return = $this->customerReturn($encryptedId);

        return DB::transaction(function () use ($return, $data): CustomerReturn {
            $locked = $this->repository->lockReturnById((int) $return->id);
            if ($locked === null || $locked->status !== CustomerReturnStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un retour brouillon peut être modifié.']);
            }
            $note = $this->findDeliveryNoteById((int) $locked->delivery_note_id);

            return $this->repository->updateReturn($locked, ['return_date' => $data['return_date'], 'reason' => $data['reason'], 'notes' => $data['notes'] ?? null], $this->prepareItems($note, $data['items']));
        });
    }

    public function verify(string $encryptedId, User $actor): CustomerReturn
    {
        $return = $this->customerReturn($encryptedId);

        return DB::transaction(function () use ($return, $actor): CustomerReturn {
            $locked = $this->repository->lockReturnById((int) $return->id);
            if ($locked === null || $locked->status !== CustomerReturnStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un retour brouillon peut être vérifié.']);
            }
            $note = $this->findDeliveryNoteById((int) $locked->delivery_note_id, true);
            $locked->load('items');
            if ($locked->items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Ajoutez au moins un produit au retour.']);
            }
            foreach ($locked->items as $item) {
                $source = $this->repository->deliveryNoteItemForReturn((int) $note->id, (int) $item->delivery_note_item_id, true);
                if ($source === null) {
                    throw ValidationException::withMessages(['items' => 'Une ligne ne correspond plus au bon de livraison.']);
                }
                $this->assertAvailableQuantity($source, (float) $item->document_quantity);
                $stock = $this->repository->lockStockForReturn((int) $source->product_id, (int) $locked->warehouse_id);
                if ($stock === null) {
                    throw ValidationException::withMessages(['items' => "Aucun stock n'est disponible pour {$source->product_name} dans cet entrepôt."]);
                }
                $this->repository->postReturnItemToStock($item, $source, $stock, (int) $actor->id, $locked->reference);
            }
            $locked->status = CustomerReturnStatus::Verified;
            $locked->verified_by = $actor->id;
            $locked->verified_at = now();

            return $this->repository->saveReturn($locked);
        });
    }

    public function cancel(string $encryptedId): CustomerReturn
    {
        $return = $this->customerReturn($encryptedId);

        return DB::transaction(function () use ($return): CustomerReturn {
            $locked = $this->repository->lockReturnById((int) $return->id);
            if ($locked === null || $locked->status !== CustomerReturnStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Seul un retour brouillon peut être annulé.']);
            }
            $locked->status = CustomerReturnStatus::Cancelled;

            return $this->repository->saveReturn($locked);
        });
    }

    private function findDeliveryNote(string $encryptedId): DeliveryNote
    {
        return $this->findDeliveryNoteById($this->decryptId($encryptedId, 'delivery_note_encrypted_id'));
    }

    private function findDeliveryNoteById(int $id, bool $lock = false): DeliveryNote
    {
        return $this->repository->deliveryNoteForReturn($id, $lock) ?? throw ValidationException::withMessages(['delivery_note_encrypted_id' => 'Sélectionnez un bon de livraison validé.']);
    }

    private function prepareItems(DeliveryNote $note, array $items): array
    {
        $prepared = [];
        $seen = [];
        foreach ($items as $index => $data) {
            $field = "items.{$index}.delivery_note_item_encrypted_id";
            $itemId = $this->decryptId($data['delivery_note_item_encrypted_id'], $field);
            if (isset($seen[$itemId])) {
                throw ValidationException::withMessages([$field => 'Une même ligne ne peut être ajoutée deux fois.']);
            }
            $seen[$itemId] = true;
            $source = $this->repository->deliveryNoteItemForReturn((int) $note->id, $itemId);
            if ($source === null) {
                throw ValidationException::withMessages([$field => 'Cette ligne ne correspond pas au bon de livraison sélectionné.']);
            }
            $quantity = (float) $data['document_quantity'];
            $this->assertAvailableQuantity($source, $quantity);
            $prepared[] = ['delivery_note_item_id' => $source->id, 'description' => $source->product_name ?? $source->description, 'document_unit' => $source->document_unit, 'document_quantity' => number_format($quantity, 6, '.', ''), 'document_amount' => null, 'condition' => $data['condition'] ?? null, 'reason' => $data['reason'] ?? null, 'observations' => $data['observations'] ?? null];
        }

        return $prepared;
    }

    private function assertAvailableQuantity(DeliveryNoteItem $source, float $quantity): void
    {
        $factor = (float) ($source->conversion_factor ?: 1);
        $delivered = (float) ($source->base_quantity ?? ((float) $source->document_quantity * $factor));
        $returnedBase = (float) $this->repository->returnedQuantity((int) $source->id) * $factor;
        $remaining = max(0, ($delivered - $returnedBase) / max($factor, 0.000001));
        if ($quantity <= 0 || $quantity > $remaining + 0.000001) {
            throw ValidationException::withMessages(['items' => "La quantité dépasse le solde retournable pour {$source->product_name}."]);
        }
    }

    private function decryptId(string $encryptedId, string $field = 'encrypted_id'): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (\Throwable) {
            throw ValidationException::withMessages([$field => 'Identifiant invalide.']);
        }
        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([$field => 'Identifiant invalide.']);
        }

        return (int) $id;
    }
}
