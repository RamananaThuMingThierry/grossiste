<?php

namespace App\Repositories;

use App\Interfaces\CategoryManagementInterface;
use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CategoryManagementRepository implements CategoryManagementInterface
{
    public function paginateCategories(array $filters, int $perPage): LengthAwarePaginator
    {
        return Category::query()
            ->with('parent:id,name')
            ->withCount('children')
            ->whereNull('parent_id')
            ->when($filters['trashed'] ?? false, fn (Builder $query) => $query->onlyTrashed())
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('is_active', $filters['status'] === 'active'))
            ->when($filters['parent_id'] ?? null, fn (Builder $query, int $parentId) => $query->where('parent_id', $parentId))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->orderBy($filters['sort_by'] ?? 'sort_order', $filters['sort_direction'] ?? 'asc')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function categoriesForParentSelect(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'parent_id', 'code', 'name']);
    }

    public function categoryById(int $id, bool $withTrashed = false): ?Category
    {
        $query = Category::query()->with('parent:id,name');

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find($id);
    }

    public function categoryDetailsById(int $id, bool $withTrashed = false): ?Category
    {
        $query = Category::query()
            ->with('parent:id,name')
            ->withCount('children');

        if ($withTrashed) {
            $query->withTrashed();
        }

        $category = $query->find($id);
        if ($category === null) {
            return null;
        }

        $parents = collect([$category]);
        while ($parents->isNotEmpty()) {
            $childrenByParent = Category::query()
                ->whereIn('parent_id', $parents->map(fn (Category $parent): int => $parent->id)->all())
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->groupBy('parent_id');
            $nextParents = collect();

            foreach ($parents as $parent) {
                $children = $childrenByParent->get($parent->id, collect());
                $parent->setRelation('children', $children);
                $parent->setAttribute('children_count', $children->count());

                foreach ($children as $child) {
                    $child->setRelation('parent', $parent);
                }

                $nextParents = $nextParents->concat($children);
            }

            $parents = $nextParents;
        }

        return $category;
    }

    public function codeExists(string $code, ?int $ignoreId = null): bool
    {
        return Category::withTrashed()
            ->where('code', $code)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        return Category::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function hasChildren(Category $category): bool
    {
        return Category::query()->where('parent_id', $category->id)->exists();
    }

    public function createCategory(array $attributes): Category
    {
        return Category::query()->create($attributes)->load('parent:id,name');
    }

    public function updateCategory(Category $category, array $attributes): Category
    {
        $category->fill($attributes)->save();

        return $category->refresh()->load('parent:id,name');
    }

    public function deleteCategory(Category $category): void
    {
        $category->delete();
    }

    public function restoreCategory(Category $category): Category
    {
        $category->restore();

        return $category->refresh()->load('parent:id,name');
    }
}
