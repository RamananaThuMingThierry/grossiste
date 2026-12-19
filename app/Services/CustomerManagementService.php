<?php

namespace App\Services;

use App\Interfaces\CustomerManagementInterface;
use App\Models\Customer;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class CustomerManagementService
{
    public function __construct(private CustomerManagementInterface $customerRepository) {}

    /** @param array<string, mixed> $filters */
    public function customers(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->customerRepository->paginateCustomers($filters, $perPage);
    }

    /** @return array<string, mixed> */
    public function options(): array
    {
        return $this->customerRepository->options();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, int $actorId): Customer
    {
        $attributes = $this->normalizeData($data);
        $attributes['created_by'] = $actorId;
        $attributes['updated_by'] = $actorId;
        $this->ensureCodeAvailable($attributes['code']);

        return $this->customerRepository->createCustomer($attributes);
    }

    /** @param array<string, mixed> $data */
    public function update(array $data, int $actorId): Customer
    {
        $customer = $this->customer($data['encrypted_id']);
        $attributes = $this->normalizeData($data);
        $attributes['updated_by'] = $actorId;
        $this->ensureCodeAvailable($attributes['code'], (int) $customer->id);

        return $this->customerRepository->updateCustomer($customer, $attributes);
    }

    public function delete(string $encryptedId): void
    {
        $this->customerRepository->deleteCustomer($this->customer($encryptedId));
    }

    public function restore(string $encryptedId): Customer
    {
        $customer = $this->customer($encryptedId, true);

        if (! $customer->trashed()) {
            throw ValidationException::withMessages(['encrypted_id' => 'Ce client est déjà actif.']);
        }

        return $this->customerRepository->restoreCustomer($customer);
    }

    private function ensureCodeAvailable(string $code, ?int $ignoreId = null): void
    {
        if ($this->customerRepository->codeExists($code, $ignoreId)) {
            throw ValidationException::withMessages(['code' => 'Ce code client est déjà utilisé.']);
        }
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function normalizeData(array $data): array
    {
        $typeId = $this->decryptId($data['customer_type_encrypted_id']);
        $type = $this->customerRepository->customerTypeById($typeId);
        if ($type === null) {
            throw ValidationException::withMessages(['customer_type_encrypted_id' => 'Le type de client sélectionné est inactif ou introuvable.']);
        }

        $groupId = null;
        if (! empty($data['customer_group_encrypted_id'])) {
            $groupId = $this->decryptId($data['customer_group_encrypted_id']);
            if ($this->customerRepository->customerGroupById($groupId) === null) {
                throw ValidationException::withMessages(['customer_group_encrypted_id' => 'Le groupe sélectionné est inactif ou introuvable.']);
            }
        }

        $nullableFields = [
            'legal_name', 'first_name', 'last_name', 'nif', 'stat', 'rcs',
            'phone', 'secondary_phone', 'email', 'website', 'description', 'notes',
        ];
        $attributes = [];
        foreach ($nullableFields as $field) {
            $value = trim((string) ($data[$field] ?? ''));
            $attributes[$field] = $value !== '' ? $value : null;
        }

        return [
            ...$attributes,
            'customer_type_id' => $type->id,
            'customer_group_id' => $groupId,
            'code' => mb_strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'currency' => mb_strtoupper(trim((string) $data['currency'])),
            'is_active' => filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN),
        ];
    }

    private function customer(string $encryptedId, bool $withTrashed = false): Customer
    {
        $id = $this->decryptId($encryptedId);

        return $this->customerRepository->customerById($id, $withTrashed)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'Le client sélectionné est introuvable.']);
    }

    private function decryptId(string $encryptedId): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (DecryptException) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        return (int) $id;
    }
}
