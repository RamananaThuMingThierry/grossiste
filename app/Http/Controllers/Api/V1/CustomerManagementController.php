<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerManagement\CustomerIndexRequest;
use App\Http\Requests\CustomerManagement\CustomerRequest;
use App\Http\Requests\CustomerManagement\DeleteCustomerRequest;
use App\Http\Requests\CustomerManagement\RestoreCustomerRequest;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CustomerAccountMovement;
use App\Models\CustomerAddress;
use App\Models\CustomerContact;
use App\Models\CustomerDocument;
use App\Services\CustomerAccountManagementService;
use App\Services\CustomerManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

class CustomerManagementController extends Controller
{
    public function details(Request $request, CustomerAccountManagementService $accountService): JsonResponse
    {
        $data = $request->validate(['encrypted_id' => ['required', 'string', 'max:500']]);
        $customer = Customer::query()->with(['customerType', 'customerGroup', 'contacts', 'addresses', 'documents'])->withCount(['contacts', 'addresses'])->findOrFail($this->decryptId($data['encrypted_id']));

        return response()->json([
            'customer' => $this->payload($customer),
            'contacts' => $customer->contacts->map(fn (CustomerContact $contact): array => $this->contactPayload($contact))->values(),
            'addresses' => $customer->addresses->map(fn (CustomerAddress $address): array => $this->addressPayload($address))->values(),
            'documents' => $customer->documents->map(fn (CustomerDocument $document): array => [
                'encrypted_id' => $document->encrypted_id,
                'type' => $document->type,
                'name' => $document->name,
                'reference' => $document->reference,
                'original_name' => $document->original_name,
                'mime_type' => $document->mime_type,
                'size' => $document->size,
                'issued_at' => $document->issued_at?->toDateString(),
                'expires_at' => $document->expires_at?->toDateString(),
                'notes' => $document->notes,
            ])->values(),
            'accounts' => collect($accountService->accounts($data['encrypted_id']))->map(fn (CustomerAccount $account): array => [
                'encrypted_id' => $account->encrypted_id,
                'currency' => $account->currency,
                'balance' => $account->balance,
                'last_movement_at' => $account->last_movement_at?->toIso8601String(),
                'is_active' => $account->is_active,
                'movements' => $account->movements->map(fn (CustomerAccountMovement $movement): array => [
                    'encrypted_id' => $movement->encrypted_id,
                    'reference' => $movement->reference,
                    'type' => $movement->type,
                    'debit' => $movement->debit,
                    'credit' => $movement->credit,
                    'balance_before' => $movement->balance_before,
                    'balance_after' => $movement->balance_after,
                    'document_reference' => $movement->document_reference,
                    'description' => $movement->description,
                    'notes' => $movement->notes,
                    'occurred_at' => $movement->occurred_at?->toIso8601String(),
                    'created_by' => $movement->creator?->name,
                ])->values(),
            ])->values(),
            'abilities' => [
                'update_contacts' => $request->user()->can('customers.update'),
                'delete_contacts' => $request->user()->can('customers.delete'),
                'update_addresses' => $request->user()->can('customers.update'),
                'delete_addresses' => $request->user()->can('customers.delete'),
                'update_documents' => $request->user()->can('customers.update'),
                'delete_documents' => $request->user()->can('customers.delete'),
                'update_accounts' => $request->user()->can('customers.update'),
            ],
        ]);
    }

    public function storeContact(Request $request): JsonResponse
    {
        $data = $this->validateContact($request, false);
        $customer = Customer::findOrFail($this->decryptId($data['customer_encrypted_id']));
        $contact = $customer->contacts()->create($this->contactAttributes($data));

        return response()->json(['contact' => $this->contactPayload($contact), 'message' => 'Contact créé.'], 201);
    }

    public function updateContact(Request $request): JsonResponse
    {
        $data = $this->validateContact($request, true);
        $customer = Customer::findOrFail($this->decryptId($data['customer_encrypted_id']));
        $contact = $customer->contacts()->findOrFail($this->decryptId($data['contact_encrypted_id']));
        $contact->update($this->contactAttributes($data));

        return response()->json(['contact' => $this->contactPayload($contact->refresh()), 'message' => 'Contact mis à jour.']);
    }

    public function destroyContact(Request $request): JsonResponse
    {
        $data = $request->validate(['customer_encrypted_id' => ['required', 'string', 'max:500'], 'contact_encrypted_id' => ['required', 'string', 'max:500']]);
        Customer::findOrFail($this->decryptId($data['customer_encrypted_id']))->contacts()->findOrFail($this->decryptId($data['contact_encrypted_id']))->delete();

        return response()->json(['message' => 'Contact supprimé.']);
    }

    public function storeAddress(Request $request): JsonResponse
    {
        $data = $this->validateAddress($request, false);
        $customer = Customer::findOrFail($this->decryptId($data['customer_encrypted_id']));
        $attributes = $this->addressAttributes($data);

        if ($attributes['is_primary']) {
            $customer->addresses()->where('is_primary', true)->get()->each(fn (CustomerAddress $address) => $address->update(['is_primary' => false]));
        }

        $address = $customer->addresses()->create($attributes);

        return response()->json(['address' => $this->addressPayload($address), 'message' => 'Adresse créée.'], 201);
    }

    public function updateAddress(Request $request): JsonResponse
    {
        $data = $this->validateAddress($request, true);
        $customer = Customer::findOrFail($this->decryptId($data['customer_encrypted_id']));
        $address = $customer->addresses()->findOrFail($this->decryptId($data['address_encrypted_id']));
        $attributes = $this->addressAttributes($data);

        if ($attributes['is_primary']) {
            $customer->addresses()->where('is_primary', true)->whereKeyNot($address->id)->get()->each(fn (CustomerAddress $otherAddress) => $otherAddress->update(['is_primary' => false]));
        }

        $address->update($attributes);

        return response()->json(['address' => $this->addressPayload($address->refresh()), 'message' => 'Adresse mise à jour.']);
    }

    public function destroyAddress(Request $request): JsonResponse
    {
        $data = $request->validate(['customer_encrypted_id' => ['required', 'string', 'max:500'], 'address_encrypted_id' => ['required', 'string', 'max:500']]);
        Customer::findOrFail($this->decryptId($data['customer_encrypted_id']))->addresses()->findOrFail($this->decryptId($data['address_encrypted_id']))->delete();

        return response()->json(['message' => 'Adresse supprimée.']);
    }

    private function validateAddress(Request $request, bool $isUpdate): array
    {
        return $request->validate([
            'customer_encrypted_id' => ['required', 'string', 'max:500'],
            'address_encrypted_id' => [$isUpdate ? 'required' : 'prohibited', 'string', 'max:500'],
            'label' => ['nullable', 'string', 'max:100'], 'type' => ['required', 'string', 'in:HEAD_OFFICE,BILLING,SHIPPING,OTHER'],
            'address' => ['required', 'string', 'max:10000'], 'city' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'], 'region' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'], 'country' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'], 'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_primary' => ['required', 'boolean'], 'is_active' => ['required', 'boolean'], 'notes' => ['nullable', 'string', 'max:10000'],
        ]);
    }

    private function addressAttributes(array $data): array
    {
        return [...$data, 'is_primary' => (bool) $data['is_active'] && (bool) $data['is_primary']];
    }

    private function addressPayload(CustomerAddress $address): array
    {
        return $address->only(['encrypted_id', 'label', 'type', 'address', 'city', 'district', 'region', 'postal_code', 'country', 'latitude', 'longitude', 'is_primary', 'is_active', 'notes']);
    }

    private function validateContact(Request $request, bool $isUpdate): array
    {
        return $request->validate([
            'customer_encrypted_id' => ['required', 'string', 'max:500'],
            'contact_encrypted_id' => [$isUpdate ? 'required' : 'prohibited', 'string', 'max:500'],
            'first_name' => ['nullable', 'string', 'max:255'], 'last_name' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'], 'phone' => ['nullable', 'string', 'max:30'],
            'secondary_phone' => ['nullable', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:255'],
            'is_primary' => ['required', 'boolean'], 'is_active' => ['required', 'boolean'], 'notes' => ['nullable', 'string', 'max:10000'],
        ]);
    }

    private function contactAttributes(array $data): array
    {
        return [...$data, 'is_primary' => (bool) $data['is_active'] && (bool) $data['is_primary']];
    }

    private function contactPayload(CustomerContact $contact): array
    {
        return $contact->only(['encrypted_id', 'first_name', 'last_name', 'position', 'phone', 'secondary_phone', 'email', 'is_primary', 'is_active', 'notes']);
    }

    private function decryptId(string $encryptedId): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        return (int) $id;
    }

    public function index(CustomerIndexRequest $request, CustomerManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        $customers = $service->customers($filters, (int) ($filters['per_page'] ?? 20));
        $actor = $request->user();

        return response()->json([
            'data' => collect($customers->items())->map(fn (Customer $customer): array => $this->payload($customer))->values(),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'total' => $customers->total(),
            ],
            'options' => $service->options(),
            'abilities' => [
                'create' => $actor->can('customers.create'),
                'update' => $actor->can('customers.update'),
                'delete' => $actor->can('customers.delete'),
                'restore' => $actor->can('customers.restore'),
            ],
        ]);
    }

    public function store(CustomerRequest $request, CustomerManagementService $service): JsonResponse
    {
        return response()->json([
            'customer' => $this->payload($service->create($request->validated(), (int) $request->user()->id)),
            'message' => 'Client créé.',
        ], 201);
    }

    public function update(CustomerRequest $request, CustomerManagementService $service): JsonResponse
    {
        return response()->json([
            'customer' => $this->payload($service->update($request->validated(), (int) $request->user()->id)),
            'message' => 'Client mis à jour.',
        ]);
    }

    public function destroy(DeleteCustomerRequest $request, CustomerManagementService $service): JsonResponse
    {
        $service->delete($request->validated('encrypted_id'));

        return response()->json(['message' => 'Client archivé.']);
    }

    public function restore(RestoreCustomerRequest $request, CustomerManagementService $service): JsonResponse
    {
        return response()->json([
            'customer' => $this->payload($service->restore($request->validated('encrypted_id'))),
            'message' => 'Client restauré.',
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(Customer $customer): array
    {
        return [
            'encrypted_id' => $customer->encrypted_id,
            'customer_type_encrypted_id' => $customer->customerType?->encrypted_id,
            'customer_type_code' => $customer->customerType?->code,
            'customer_type_name' => $customer->customerType?->name,
            'customer_group_encrypted_id' => $customer->customerGroup?->encrypted_id,
            'customer_group_code' => $customer->customerGroup?->code,
            'customer_group_name' => $customer->customerGroup?->name,
            'code' => $customer->code,
            'name' => $customer->name,
            'legal_name' => $customer->legal_name,
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'nif' => $customer->nif,
            'stat' => $customer->stat,
            'rcs' => $customer->rcs,
            'phone' => $customer->phone,
            'secondary_phone' => $customer->secondary_phone,
            'email' => $customer->email,
            'website' => $customer->website,
            'currency' => $customer->currency,
            'description' => $customer->description,
            'notes' => $customer->notes,
            'is_active' => $customer->is_active,
            'deleted_at' => $customer->deleted_at,
            'contacts_count' => $customer->contacts_count ?? 0,
            'addresses_count' => $customer->addresses_count ?? 0,
            'account_balance' => $customer->accounts_sum_balance ?? 0,
        ];
    }
}
