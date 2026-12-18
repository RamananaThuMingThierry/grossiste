<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierAddressManagement\DeleteSupplierAddressRequest;
use App\Http\Requests\SupplierAddressManagement\SupplierAddressRequest;
use App\Models\SupplierAddress;
use App\Services\SupplierAddressManagementService;
use Illuminate\Http\JsonResponse;

class SupplierAddressManagementController extends Controller
{
    public function store(SupplierAddressRequest $request, SupplierAddressManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $address = $service->create($data['supplier_encrypted_id'], $data);

        return response()->json([
            'address' => $this->addressPayload($address),
            'message' => 'Adresse fournisseur créée.',
        ], 201);
    }

    public function update(SupplierAddressRequest $request, SupplierAddressManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $address = $service->update($data['supplier_encrypted_id'], $data['address_encrypted_id'], $data);

        return response()->json([
            'address' => $this->addressPayload($address),
            'message' => 'Adresse fournisseur mise à jour.',
        ]);
    }

    public function destroy(DeleteSupplierAddressRequest $request, SupplierAddressManagementService $service): JsonResponse
    {
        $service->delete(
            $request->validated('supplier_encrypted_id'),
            $request->validated('address_encrypted_id'),
        );

        return response()->json(['message' => 'Adresse fournisseur supprimée.']);
    }

    /** @return array<string, mixed> */
    private function addressPayload(SupplierAddress $address): array
    {
        return [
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
        ];
    }
}
