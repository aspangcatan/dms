<?php

namespace App\Services;

use App\DataTransferObjects\Categories\DocumentCategoryData;
use App\Enums\AuditAction;
use App\Exceptions\BusinessRuleException;
use App\Models\DocumentCategory;
use App\Models\User;
use App\Repositories\Contracts\DocumentCategoryRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DocumentCategoryService
{
    public function __construct(
        private readonly DocumentCategoryRepository $categories,
        private readonly AuditService $audit,
    ) {
    }

    /** @return Collection<int, DocumentCategory> */
    public function list(): Collection
    {
        return $this->categories->allWithUsage();
    }

    /** Choices for a form or filter. */
    public function options(bool $activeOnly): Collection
    {
        return $this->categories->all($activeOnly)->map(fn (DocumentCategory $category) => $category->only(['id', 'name', 'description']));
    }

    public function create(DocumentCategoryData $data, User $actor): DocumentCategory
    {
        return DB::transaction(function () use ($data, $actor) {
            $category = $this->categories->create($data->toAttributes());
            $this->audit->record(AuditAction::CategoryCreated, $actor, $category, $data->toAttributes());

            return $category;
        });
    }

    /** New days apply to documents published from now on; existing grants keep their expiry. */
    public function update(DocumentCategory $category, DocumentCategoryData $data, User $actor): DocumentCategory
    {
        return DB::transaction(function () use ($category, $data, $actor) {
            $before = $category->only(array_keys($data->toAttributes()));
            $this->categories->update($category, $data->toAttributes());
            $this->audit->record(AuditAction::CategoryUpdated, $actor, $category, [
                'before' => $before,
                'after' => $data->toAttributes(),
            ]);

            return $category;
        });
    }

    public function delete(DocumentCategory $category, User $actor): void
    {
        DB::transaction(function () use ($category, $actor) {
            if ($this->categories->isInUse($category)) {
                throw new BusinessRuleException("\"{$category->name}\" is already used by a request, so it can't be deleted. Make it inactive instead.");
            }

            $this->audit->record(AuditAction::CategoryDeleted, $actor, $category, ['name' => $category->name]);
            $this->categories->delete($category);
        });
    }
}
