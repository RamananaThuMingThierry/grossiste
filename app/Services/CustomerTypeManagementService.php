<?php

namespace App\Services;

use App\Interfaces\CustomerTypeManagementInterface;
use App\Models\CustomerType;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class CustomerTypeManagementService
{
    public function __construct(private CustomerTypeManagementInterface $customerTypeRepository) {}

    /** @param array<string, bool|int|string> $filters */
    public function customerTypes(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->customerTypeRepository->paginateCustomerTypes($filters, $perPage);
    }

    /** @param array<string, bool|int|string|null> $data */
    public function create(array $data): CustomerType
    {
        $data = $this->normalizeData($data);
        $this->ensureCodeAvailable($data['code']);

        return $this->customerTypeRepository->createCustomerType($data);
    }

    /** @param array<string, bool|int|string|null> $data */
    public function update(array $data): CustomerType
    {
        $customerType = $this->customerType($data['encrypted_id']);
        $attributes = $this->normalizeData($data);
        $this->ensureCodeAvailable($attributes['code'], (int) $customerType->id);

        return $this->customerTypeRepository->updateCustomerType($customerType, $attributes);
    }

    public function delete(string $encryptedId): void
    {
        $customerType = $this->customerType($encryptedId);

        if ($this->customerTypeRepository->hasCustomers($customerType)) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Ce type est déjà utilisé par des clients et ne peut pas être supprimé.',
            ]);
        }

        $this->customerTypeRepository->deleteCustomerType($customerType);
    }

    public function restore(string $encryptedId): CustomerType
    {
        $customerType = $this->customerType($encryptedId, true);

        if (! $customerType->trashed()) {
            throw ValidationException::withMessages(['encrypted_id' => 'Ce type de client est déjà actif.']);
        }

        return $this->customerTypeRepository->restoreCustomerType($customerType);
    }

    private function ensureCodeAvailable(string $code, ?int $ignoreId = null): void
    {
        if ($this->customerTypeRepository->codeExists($code, $ignoreId)) {
            throw ValidationException::withMessages(['code' => 'Ce code est déjà utilisé.']);
        }
    }

    /** @param array<string, bool|int|string|null> $data
     * @return array{code: string, name: string, description: string|null, is_active: bool, sort_order: int}
     */
    private function normalizeData(array $data): array
    {
        return [
            'code' => mb_strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'description' => isset($data['description']) && trim((string) $data['description']) !== '' ? trim((string) $data['description']) : null,
            'is_active' => filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN),
            'sort_order' => (int) $data['sort_order'],
        ];
    }

    private function customerType(string $encryptedId, bool $withTrashed = false): CustomerType
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (DecryptException) {
            throw ValidationException::withMessages(['encrypted_id' => 'Le type de client sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['encrypted_id' => 'Le type de client sélectionné est invalide.']);
        }

        return $this->customerTypeRepository->customerTypeById((int) $id, $withTrashed)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'Le type de client sélectionné est introuvable.']);
    }
}
