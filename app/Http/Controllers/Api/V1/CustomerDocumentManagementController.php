<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerDocumentManagement\CustomerDocumentRequest;
use App\Http\Requests\CustomerDocumentManagement\DeleteCustomerDocumentRequest;
use App\Http\Requests\CustomerDocumentManagement\DownloadCustomerDocumentRequest;
use App\Models\CustomerDocument;
use App\Services\CustomerDocumentManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerDocumentManagementController extends Controller
{
    public function store(CustomerDocumentRequest $request, CustomerDocumentManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $document = $service->create($data['customer_encrypted_id'], $data, (int) $request->user()->getKey());

        return response()->json(['document' => $this->documentPayload($document), 'message' => 'Document client ajouté.'], 201);
    }

    public function update(CustomerDocumentRequest $request, CustomerDocumentManagementService $service): JsonResponse
    {
        $data = $request->validated();
        $document = $service->update($data['customer_encrypted_id'], $data['document_encrypted_id'], $data);

        return response()->json(['document' => $this->documentPayload($document), 'message' => 'Document client mis à jour.']);
    }

    public function destroy(DeleteCustomerDocumentRequest $request, CustomerDocumentManagementService $service): JsonResponse
    {
        $service->delete($request->validated('customer_encrypted_id'), $request->validated('document_encrypted_id'));

        return response()->json(['message' => 'Document client supprimé.']);
    }

    public function download(DownloadCustomerDocumentRequest $request, CustomerDocumentManagementService $service): StreamedResponse
    {
        $document = $service->findForDownload($request->validated('customer_encrypted_id'), $request->validated('document_encrypted_id'));

        return Storage::disk($document->disk)->download($document->path, $document->original_name ?: $document->name);
    }

    /** @return array<string, mixed> */
    private function documentPayload(CustomerDocument $document): array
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
