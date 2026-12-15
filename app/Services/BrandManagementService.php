<?php

namespace App\Services;

use App\Interfaces\BrandManagementInterface;
use App\Models\Brand;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class BrandManagementService
{
    public function __construct(private BrandManagementInterface $brandRepository) {}

    /** @param array<string, mixed> $filters */
    public function brands(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->brandRepository->paginateBrands($filters, $perPage);
    }

    /** @param array<string, mixed> $data */
    public function createBrand(array $data): Brand
    {
        $attributes = $this->prepareAttributes($data);
        $attributes['logo'] = $this->storeLogo($data['logo'] ?? null);

        return $this->brandRepository->createBrand($attributes);
    }

    /** @param array<string, mixed> $data */
    public function updateBrand(string $encryptedId, array $data): Brand
    {
        $brand = $this->findBrand($encryptedId);
        $oldLogo = $brand->logo;
        $attributes = $this->prepareAttributes($data, $brand);
        $newLogo = $this->storeLogo($data['logo'] ?? null);

        if ($newLogo !== null) {
            $attributes['logo'] = $newLogo;
        }

        $updatedBrand = $this->brandRepository->updateBrand($brand, $attributes);

        if ($newLogo !== null && $oldLogo !== null) {
            Storage::disk('public')->delete($oldLogo);
        }

        return $updatedBrand;
    }

    public function deleteBrand(string $encryptedId): void
    {
        $this->brandRepository->deleteBrand($this->findBrand($encryptedId));
    }

    public function restoreBrand(string $encryptedId): Brand
    {
        $brand = $this->findBrand($encryptedId, true);

        if (! $brand->trashed()) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Cette marque n’est pas supprimée.',
            ]);
        }

        return $this->brandRepository->restoreBrand($brand);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function prepareAttributes(array $data, ?Brand $brand = null): array
    {
        $code = trim($data['code']);
        if ($this->brandRepository->codeExists($code, $brand?->id)) {
            throw ValidationException::withMessages(['code' => 'Ce code est déjà utilisé.']);
        }

        return [
            'code' => $code,
            'name' => trim($data['name']),
            'slug' => $this->uniqueSlug(($data['slug'] ?? '') ?: $data['name'], $brand?->id),
            'description' => $data['description'] ?? null,
            'is_active' => (bool) $data['is_active'],
        ];
    }

    private function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($value);
        if ($baseSlug === '') {
            $baseSlug = 'marque';
        }

        $slug = $baseSlug;
        $suffix = 2;
        while ($this->brandRepository->slugExists($slug, $ignoreId)) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function storeLogo(mixed $logo): ?string
    {
        if (! $logo instanceof UploadedFile) {
            return null;
        }

        return $logo->store('brands', 'public');
    }

    private function findBrand(string $encryptedId, bool $withTrashed = false): Brand
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        return $this->brandRepository->brandById((int) $id, $withTrashed)
            ?? throw ValidationException::withMessages([
                'encrypted_id' => 'La marque sélectionnée est introuvable.',
            ]);
    }
}
