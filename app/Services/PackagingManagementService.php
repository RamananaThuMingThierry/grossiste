<?php

namespace App\Services;

use App\Interfaces\PackagingManagementInterface;
use App\Models\Packaging;
use App\Models\PackagingType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class PackagingManagementService
{
    public function __construct(private PackagingManagementInterface $packagingRepository) {}

    /** @param array<string, mixed> $filters */
    public function packagings(array $filters, int $perPage): LengthAwarePaginator
    {
        if (isset($filters['packaging_type_encrypted_id'])) {
            $filters['packaging_type_id'] = $this->activePackagingTypeId($filters['packaging_type_encrypted_id']);
            unset($filters['packaging_type_encrypted_id']);
        }

        return $this->packagingRepository->paginatePackagings($filters, $perPage);
    }

    /** @return Collection<int, array{encrypted_id: string|null, code: string, name: string}> */
    public function packagingTypeOptions(): Collection
    {
        return $this->packagingRepository->packagingTypeOptions()
            ->map(fn (PackagingType $packagingType): array => [
                'encrypted_id' => $packagingType->encrypted_id,
                'code' => $packagingType->code,
                'name' => $packagingType->name,
            ]);
    }

    /** @param array<string, mixed> $data */
    public function createPackaging(array $data): Packaging
    {
        $attributes = $this->prepareAttributes($data);
        $attributes['image'] = $this->storeImage($data['image'] ?? null);

        return $this->packagingRepository->createPackaging($attributes);
    }

    /** @param array<string, mixed> $data */
    public function updatePackaging(string $encryptedId, array $data): Packaging
    {
        $packaging = $this->findPackaging($encryptedId);
        $oldImage = $packaging->image;
        $attributes = $this->prepareAttributes($data, $packaging);
        $newImage = $this->storeImage($data['image'] ?? null);

        if ($newImage !== null) {
            $attributes['image'] = $newImage;
        }

        $updatedPackaging = $this->packagingRepository->updatePackaging($packaging, $attributes);

        if ($newImage !== null && $oldImage !== null) {
            Storage::disk('public')->delete($oldImage);
        }

        return $updatedPackaging;
    }

    public function deletePackaging(string $encryptedId): void
    {
        $this->packagingRepository->deletePackaging($this->findPackaging($encryptedId));
    }

    public function restorePackaging(string $encryptedId): Packaging
    {
        $packaging = $this->findPackaging($encryptedId, true);

        if (! $packaging->trashed()) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Cet emballage n’est pas supprimé.',
            ]);
        }

        return $this->packagingRepository->restorePackaging($packaging);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function prepareAttributes(array $data, ?Packaging $packaging = null): array
    {
        $code = mb_strtoupper(trim($data['code']));
        if ($this->packagingRepository->codeExists($code, $packaging?->id)) {
            throw ValidationException::withMessages(['code' => 'Ce code est déjà utilisé.']);
        }

        return [
            'packaging_type_id' => $this->activePackagingTypeId($data['packaging_type_encrypted_id']),
            'code' => $code,
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'size' => $data['size'] ?? null,
            'material' => $data['material'] ?? null,
            'is_reusable' => (bool) $data['is_reusable'],
            'is_returnable' => (bool) $data['is_returnable'],
            'is_deposit_required' => (bool) $data['is_deposit_required'],
            'deposit_amount' => $data['deposit_amount'] ?? 0,
            'cost_price' => $data['cost_price'] ?? 0,
            'is_active' => (bool) $data['is_active'],
        ];
    }

    private function activePackagingTypeId(string $encryptedId): int
    {
        $id = $this->decryptId($encryptedId, 'packaging_type_encrypted_id');

        return $this->packagingRepository->packagingTypeById($id)
            ?? throw ValidationException::withMessages([
                'packaging_type_encrypted_id' => 'Le type d’emballage sélectionné est indisponible.',
            ]);
    }

    private function storeImage(mixed $image): ?string
    {
        if (! $image instanceof UploadedFile) {
            return null;
        }

        return $image->store('packagings', 'public');
    }

    private function findPackaging(string $encryptedId, bool $withTrashed = false): Packaging
    {
        $id = $this->decryptId($encryptedId, 'encrypted_id');

        return $this->packagingRepository->packagingById($id, $withTrashed)
            ?? throw ValidationException::withMessages([
                'encrypted_id' => 'L’emballage sélectionné est introuvable.',
            ]);
    }

    private function decryptId(string $encryptedId, string $field): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        return (int) $id;
    }
}
