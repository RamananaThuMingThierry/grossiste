<?php

namespace App\Interfaces;

use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CategoryManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginateCategories(array $filters, int $perPage): LengthAwarePaginator;

    public function categoriesForParentSelect(): Collection;

    public function categoryById(int $id, bool $withTrashed = false): ?Category;

    public function categoryDetailsById(int $id, bool $withTrashed = false): ?Category;

    public function codeExists(string $code, ?int $ignoreId = null): bool;

    public function slugExists(string $slug, ?int $ignoreId = null): bool;

    public function hasChildren(Category $category): bool;

    /** @param array<string, mixed> $attributes */
    public function createCategory(array $attributes): Category;

    /** @param array<string, mixed> $attributes */
    public function updateCategory(Category $category, array $attributes): Category;

    public function deleteCategory(Category $category): void;

    public function restoreCategory(Category $category): Category;
}
