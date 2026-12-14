<?php

namespace App\Services;

use App\Interfaces\CategoryManagementInterface;
use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CategoryManagementService
{
    public function __construct(private CategoryManagementInterface $categoryRepository) {}

    /** @param array<string, mixed> $filters */
    public function categories(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->categoryRepository->paginateCategories($filters, $perPage);
    }

    public function parentOptions(): array
    {
        return $this->categoryRepository->categoriesForParentSelect()
            ->map(fn (Category $category): array => [
                'encrypted_id' => $category->encrypted_id,
                'code' => $category->code,
                'name' => $category->name,
            ])
            ->all();
    }

    public function categoryDetails(string $encryptedId): Category
    {
        $id = $this->decryptId($encryptedId, 'encrypted_id');

        return $this->categoryRepository->categoryDetailsById($id, true)
            ?? throw ValidationException::withMessages([
                'encrypted_id' => 'La catégorie sélectionnée est introuvable.',
            ]);
    }

    /** @param array<string, mixed> $data */
    public function createCategory(array $data): Category
    {
        $attributes = $this->prepareAttributes($data);
        $attributes['image'] = $this->storeImage($data['image'] ?? null);

        return $this->categoryRepository->createCategory($attributes);
    }

    /** @param array<string, mixed> $data */
    public function updateCategory(string $encryptedId, array $data): Category
    {
        $category = $this->findCategory($encryptedId);
        $oldImage = $category->image;
        $attributes = $this->prepareAttributes($data, $category);
        $newImage = $this->storeImage($data['image'] ?? null);

        if ($newImage !== null) {
            $attributes['image'] = $newImage;
        }

        $updatedCategory = $this->categoryRepository->updateCategory($category, $attributes);

        if ($newImage !== null && $oldImage !== null) {
            Storage::disk('public')->delete($oldImage);
        }

        return $updatedCategory;
    }

    public function deleteCategory(string $encryptedId): void
    {
        $category = $this->findCategory($encryptedId);

        if ($this->categoryRepository->hasChildren($category)) {
            throw ValidationException::withMessages([
                'category' => 'Cette catégorie contient des sous-catégories et ne peut pas être supprimée.',
            ]);
        }

        $this->categoryRepository->deleteCategory($category);
    }

    public function restoreCategory(string $encryptedId): Category
    {
        $category = $this->findCategory($encryptedId, true);

        if (! $category->trashed()) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Cette catégorie n’est pas supprimée.',
            ]);
        }

        if ($category->parent_id !== null) {
            $parent = $this->categoryRepository->categoryById($category->parent_id);
            if ($parent === null || ! $parent->is_active) {
                throw ValidationException::withMessages([
                    'encrypted_id' => 'La catégorie parente doit être active avant cette restauration.',
                ]);
            }
        }

        return $this->categoryRepository->restoreCategory($category);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function prepareAttributes(array $data, ?Category $category = null): array
    {
        $parentId = $this->decryptId($data['parent_encrypted_id'] ?? null, 'parent_encrypted_id');
        $this->assertValidParent($parentId, $category);

        $code = trim($data['code']);
        if ($this->categoryRepository->codeExists($code, $category?->id)) {
            throw ValidationException::withMessages(['code' => 'Ce code est déjà utilisé.']);
        }

        return [
            'parent_id' => $parentId,
            'code' => $code,
            'name' => trim($data['name']),
            'slug' => $this->uniqueSlug(($data['slug'] ?? '') ?: $data['name'], $category?->id),
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => (bool) $data['is_active'],
        ];
    }

    private function assertValidParent(?int $parentId, ?Category $category): void
    {
        if ($parentId === null) {
            return;
        }

        $parent = $this->categoryRepository->categoryById($parentId);
        if ($parent === null || ! $parent->is_active) {
            throw ValidationException::withMessages([
                'parent_encrypted_id' => 'La catégorie parente sélectionnée est indisponible.',
            ]);
        }

        while ($parent !== null) {
            if ($category !== null && $parent->is($category)) {
                throw ValidationException::withMessages([
                    'parent_encrypted_id' => 'Une catégorie ne peut pas être son propre parent ou dépendre de sa descendance.',
                ]);
            }

            $parent = $parent->parent_id === null
                ? null
                : $this->categoryRepository->categoryById($parent->parent_id);
        }
    }

    private function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($value);
        if ($baseSlug === '') {
            $baseSlug = 'categorie';
        }

        $slug = $baseSlug;
        $suffix = 2;
        while ($this->categoryRepository->slugExists($slug, $ignoreId)) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function storeImage(mixed $image): ?string
    {
        if (! $image instanceof UploadedFile) {
            return null;
        }

        return $image->store('categories', 'public');
    }

    private function findCategory(string $encryptedId, bool $withTrashed = false): Category
    {
        $id = $this->decryptId($encryptedId, 'encrypted_id');

        return $this->categoryRepository->categoryById($id, $withTrashed)
            ?? throw ValidationException::withMessages([
                'encrypted_id' => 'La catégorie sélectionnée est introuvable.',
            ]);
    }

    private function decryptId(?string $encryptedId, string $field): ?int
    {
        if ($encryptedId === null || $encryptedId === '') {
            return null;
        }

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
