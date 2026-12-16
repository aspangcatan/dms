<?php

namespace App\Repositories\Contracts;

use App\Models\DocumentCategory;
use Illuminate\Support\Collection;

interface DocumentCategoryRepository
{
    /** @return Collection<int, DocumentCategory> with requests_count and documents_count */
    public function allWithUsage(): Collection;

    public function create(array $attributes): DocumentCategory;

    public function update(DocumentCategory $category, array $attributes): DocumentCategory;

    public function delete(DocumentCategory $category): void;

    public function isInUse(DocumentCategory $category): bool;
}
