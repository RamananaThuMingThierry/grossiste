<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierContactManagement\DeleteSupplierContactRequest;
use App\Http\Requests\SupplierContactManagement\SupplierContactRequest;
use App\Models\SupplierContact;
use App\Services\SupplierContactManagementService;
use Illuminate\Http\JsonResponse;

class SupplierContactManagementController extends Controller
{
    public function store(SupplierContactRequest $request, SupplierContactManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $contact = $service->create($data['supplier_encrypted_id'], $data);

        return response()->json([
            'contact' => $this->contactPayload($contact),
            'message' => 'Contact fournisseur créé.',
        ], 201);
    }

    public function update(SupplierContactRequest $request, SupplierContactManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $contact = $service->update($data['supplier_encrypted_id'], $data['contact_encrypted_id'], $data);

        return response()->json([
            'contact' => $this->contactPayload($contact),
            'message' => 'Contact fournisseur mis à jour.',
        ]);
    }

    public function destroy(DeleteSupplierContactRequest $request, SupplierContactManagementService $service): JsonResponse
    {
        $service->delete(
            $request->validated('supplier_encrypted_id'),
            $request->validated('contact_encrypted_id'),
        );

        return response()->json(['message' => 'Contact fournisseur supprimé.']);
    }

    /** @return array<string, mixed> */
    private function contactPayload(SupplierContact $contact): array
    {
        return [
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
        ];
    }
}
