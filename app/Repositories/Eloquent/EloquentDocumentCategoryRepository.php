<?php

namespace App\Repositories\Eloquent;

use App\Models\DocumentCategory;
use App\Repositories\Contracts\DocumentCategoryRepository;
use Illuminate\Support\Collection;

class EloquentDocumentCategoryRepository implements DocumentCategoryRepository
{
    public function allWithUsage(): Collection
    {
        return DocumentCategory::withCount(['requests', 'documents'])->orderBy('name')->get();
    }

    public function all(bool $activeOnly): Collection
    {
        return DocumentCategory::when($activeOnly, fn ($query) => $query->where('is_active', true))->orderBy('name')->get();
    }

    public function withLongestAccess(): ?DocumentCategory
    {
        return DocumentCategory::orderByDesc('access_days')->first();
    }

    public function create(array $attributes): DocumentCategory
    {
        return DocumentCategory::create($attributes);
    }

    public function update(DocumentCategory $category, array $attributes): DocumentCategory
    {
        $category->update($attributes);

        return $category;
    }

    public function delete(DocumentCategory $category): void
    {
        $category->delete();
    }

    public function isInUse(DocumentCategory $category): bool
    {
        return $category->requests()->exists() || $category->documents()->exists();
    }
}
