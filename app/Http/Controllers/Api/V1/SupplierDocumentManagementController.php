<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierDocumentManagement\DeleteSupplierDocumentRequest;
use App\Http\Requests\SupplierDocumentManagement\SupplierDocumentDownloadRequest;
use App\Http\Requests\SupplierDocumentManagement\SupplierDocumentRequest;
use App\Models\SupplierDocument;
use App\Services\SupplierDocumentManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierDocumentManagementController extends Controller
{
    public function store(SupplierDocumentRequest $request, SupplierDocumentManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $document = $service->create($data['supplier_encrypted_id'], $data, (int) $request->user()->getKey());

        return response()->json([
            'document' => $this->documentPayload($document),
            'message' => 'Document fournisseur ajouté.',
        ], 201);
    }

    public function update(SupplierDocumentRequest $request, SupplierDocumentManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $document = $service->update($data['supplier_encrypted_id'], $data['document_encrypted_id'], $data);

        return response()->json([
            'document' => $this->documentPayload($document),
            'message' => 'Document fournisseur mis à jour.',
        ]);
    }

    public function destroy(DeleteSupplierDocumentRequest $request, SupplierDocumentManagementService $service): JsonResponse
    {
        $service->delete(
            $request->validated('supplier_encrypted_id'),
            $request->validated('document_encrypted_id'),
        );

        return response()->json(['message' => 'Document fournisseur supprimé.']);
    }

    public function download(SupplierDocumentDownloadRequest $request, SupplierDocumentManagementService $service): StreamedResponse
    {
        $document = $service->findForDownload(
            $request->validated('supplier_encrypted_id'),
            $request->validated('document_encrypted_id'),
        );

        return Storage::disk($document->disk)->download(
            $document->path,
            $document->original_name ?: $document->name,
        );
    }

    /** @return array<string, mixed> */
    private function documentPayload(SupplierDocument $document): array
    {
        return [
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
        ];
    }
}
