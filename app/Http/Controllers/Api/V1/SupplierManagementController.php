<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierManagement\DeleteSupplierRequest;
use App\Http\Requests\SupplierManagement\RestoreSupplierRequest;
use App\Http\Requests\SupplierManagement\SupplierDetailRequest;
use App\Http\Requests\SupplierManagement\SupplierIndexRequest;
use App\Http\Requests\SupplierManagement\SupplierRequest;
use App\Models\Supplier;
use App\Models\SupplierAddress;
use App\Models\SupplierContact;
use App\Models\SupplierDocument;
use App\Services\SupplierManagementService;
use Illuminate\Http\JsonResponse;

class SupplierManagementController extends Controller
{
    public function details(SupplierDetailRequest $request, SupplierManagementService $service): JsonResponse
    {
        $supplier = $service->supplierDetails($request->validated('encrypted_id'));

        return response()->json([
            'supplier' => $this->supplierPayload($supplier),
            'contacts' => $supplier->contacts->map(fn (SupplierContact $contact): array => [
                'encrypted_id' => $contact->encrypted_id,
                'first_name' => $contact->first_name,
                'last_name' => $contact->last_name,
                'position' => $contact->position,
                'phone' => $contact->phone,
                'secondary_phone' => $contact->secondary_phone,
                'email' => $contact->email,
                'is_primary' => $contact->is_primary,
                'is_active' => $contact->is_active,
                'notes' => $contact->notes,
            ])->values(),
            'addresses' => $supplier->addresses->map(fn (SupplierAddress $address): array => [
                'encrypted_id' => $address->encrypted_id,
                'label' => $address->label,
                'type' => $address->type,
                'address' => $address->address,
                'city' => $address->city,
                'district' => $address->district,
                'region' => $address->region,
                'postal_code' => $address->postal_code,
                'country' => $address->country,
                'is_primary' => $address->is_primary,
                'is_active' => $address->is_active,
            ])->values(),
            'documents' => $supplier->documents->map(fn (SupplierDocument $document): array => [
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
            'abilities' => [
                'update_contacts' => $request->user()->can('suppliers.update'),
                'delete_contacts' => $request->user()->can('suppliers.delete'),
                'update_addresses' => $request->user()->can('suppliers.update'),
                'delete_addresses' => $request->user()->can('suppliers.delete'),
                'update_documents' => $request->user()->can('suppliers.update'),
                'delete_documents' => $request->user()->can('suppliers.delete'),
            ],
        ]);
    }

    public function index(SupplierIndexRequest $request, SupplierManagementService $service): JsonResponse
    {
        $filters = $request->validated();
        $suppliers = $service->suppliers($filters, (int) ($filters['per_page'] ?? 20));
        $actor = $request->user();

        return response()->json([
            'data' => collect($suppliers->items())->map(fn (Supplier $supplier): array => $this->supplierPayload($supplier))->values(),
            'meta' => [
                'current_page' => $suppliers->currentPage(),
                'last_page' => $suppliers->lastPage(),
                'total' => $suppliers->total(),
            ],
            'abilities' => [
                'create' => $actor->can('suppliers.create'),
                'update' => $actor->can('suppliers.update'),
                'delete' => $actor->can('suppliers.delete'),
                'restore' => $actor->can('suppliers.restore'),
            ],
        ]);
    }

    public function store(SupplierRequest $request, SupplierManagementService $service): JsonResponse
    {
        $supplier = $service->createSupplier($request->validated(), (int) $request->user()->id);

        return response()->json([
            'supplier' => $this->supplierPayload($supplier),
            'message' => 'Fournisseur créé.',
        ], 201);
    }

    public function update(SupplierRequest $request, SupplierManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $supplier = $service->updateSupplier($data['encrypted_id'], $data);

        return response()->json([
            'supplier' => $this->supplierPayload($supplier),
            'message' => 'Fournisseur mis à jour.',
        ]);
    }

    public function destroy(DeleteSupplierRequest $request, SupplierManagementService $service): JsonResponse
    {
        $service->deleteSupplier($request->validated('encrypted_id'));

        return response()->json(['message' => 'Fournisseur archivé.']);
    }

    public function restore(RestoreSupplierRequest $request, SupplierManagementService $service): JsonResponse
    {
        $supplier = $service->restoreSupplier($request->validated('encrypted_id'));

        return response()->json([
            'supplier' => $this->supplierPayload($supplier),
            'message' => 'Fournisseur restauré.',
        ]);
    }

    /** @return array<string, mixed> */
    private function supplierPayload(Supplier $supplier): array
    {
        $contact = $supplier->primaryContact;
        $address = $supplier->primaryAddress;

        return [
            'encrypted_id' => $supplier->encrypted_id,
            'code' => $supplier->code,
            'name' => $supplier->name,
            'legal_name' => $supplier->legal_name,
            'type' => $supplier->type,
            'nif' => $supplier->nif,
            'stat' => $supplier->stat,
            'rcs' => $supplier->rcs,
            'phone' => $supplier->phone,
            'email' => $supplier->email,
            'website' => $supplier->website,
            'currency' => $supplier->currency,
            'description' => $supplier->description,
            'notes' => $supplier->notes,
            'is_active' => $supplier->is_active,
            'deleted_at' => $supplier->deleted_at,
            'primary_contact' => $contact ? [
                'first_name' => $contact->first_name,
                'last_name' => $contact->last_name,
                'position' => $contact->position,
                'phone' => $contact->phone,
                'email' => $contact->email,
            ] : null,
            'primary_address' => $address ? [
                'address' => $address->address,
                'city' => $address->city,
                'region' => $address->region,
                'country' => $address->country,
            ] : null,
        ];
    }
}
