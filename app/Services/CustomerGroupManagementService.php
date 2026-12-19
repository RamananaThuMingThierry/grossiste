<?php

namespace App\Services;

use App\Interfaces\CustomerGroupManagementInterface;
use App\Models\CustomerGroup;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class CustomerGroupManagementService
{
    public function __construct(private CustomerGroupManagementInterface $customerGroupRepository) {}

    /** @param array<string, mixed> $filters */
    public function customerGroups(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->customerGroupRepository->paginateCustomerGroups($filters, $perPage);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): CustomerGroup
    {
        $attributes = $this->normalizeData($data);
        $this->ensureCodeAvailable($attributes['code']);

        return $this->customerGroupRepository->createCustomerGroup($attributes);
    }

    /** @param array<string, mixed> $data */
    public function update(array $data): CustomerGroup
    {
        $customerGroup = $this->customerGroup($data['encrypted_id']);
        $attributes = $this->normalizeData($data);
        $this->ensureCodeAvailable($attributes['code'], (int) $customerGroup->id);

        return $this->customerGroupRepository->updateCustomerGroup($customerGroup, $attributes);
    }

    public function delete(string $encryptedId): void
    {
        $customerGroup = $this->customerGroup($encryptedId);

        if ($this->customerGroupRepository->hasCustomers($customerGroup)) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Ce groupe contient des clients et ne peut pas être supprimé.',
            ]);
        }

        $this->customerGroupRepository->deleteCustomerGroup($customerGroup);
    }

    public function restore(string $encryptedId): CustomerGroup
    {
        $customerGroup = $this->customerGroup($encryptedId, true);

        if (! $customerGroup->trashed()) {
            throw ValidationException::withMessages(['encrypted_id' => 'Ce groupe de clients est déjà actif.']);
        }

        return $this->customerGroupRepository->restoreCustomerGroup($customerGroup);
    }

    private function ensureCodeAvailable(string $code, ?int $ignoreId = null): void
    {
        if ($this->customerGroupRepository->codeExists($code, $ignoreId)) {
            throw ValidationException::withMessages(['code' => 'Ce code est déjà utilisé.']);
        }
    }

    /** @param array<string, mixed> $data
     * @return array{code: string, name: string, description: string|null, is_active: bool, sort_order: int}
     */
    private function normalizeData(array $data): array
    {
        $description = trim((string) ($data['description'] ?? ''));

        return [
            'code' => mb_strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'description' => $description !== '' ? $description : null,
            'is_active' => filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN),
            'sort_order' => (int) $data['sort_order'],
        ];
    }

    private function customerGroup(string $encryptedId, bool $withTrashed = false): CustomerGroup
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (DecryptException) {
            throw ValidationException::withMessages(['encrypted_id' => 'Le groupe sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['encrypted_id' => 'Le groupe sélectionné est invalide.']);
        }

        return $this->customerGroupRepository->customerGroupById((int) $id, $withTrashed)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'Le groupe sélectionné est introuvable.']);
    }
}
