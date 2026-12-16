<?php

namespace App\Repositories\Eloquent;

use App\DataTransferObjects\Requests\RequestFilters;
use App\Enums\ActivityType;
use App\Models\DocumentRequest;
use App\Repositories\Contracts\DocumentRequestRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentDocumentRequestRepository implements DocumentRequestRepository
{
    public function create(array $attributes): DocumentRequest
    {
        $request = (new DocumentRequest())->forceFill($attributes);
        $request->save();
        $request->forceFill(['reference_number' => sprintf('MRR-%s-%06d', $request->created_at->format('Y'), $request->id)])->save();

        return $request;
    }

    public function lock(int $id): DocumentRequest
    {
        return DocumentRequest::lockForUpdate()->findOrFail($id);
    }

    public function update(DocumentRequest $request, array $attributes): void
    {
        $request->forceFill($attributes)->save();
    }

    public function hasPublishedDocument(DocumentRequest $request): bool
    {
        return $request->documents()->where('is_published', true)->exists();
    }

    public function paginate(RequestFilters $filters, ?int $requesterId, array $matchingDoctorIds, int $perPage = 20): LengthAwarePaginator
    {
        $direction = $filters->queue->oldestFirst() && $requesterId === null ? 'asc' : 'desc';

        return $this->listed($requesterId)
            ->whereIn('status', $filters->queue->statuses())
            ->when($filters->categoryId, fn (Builder $query, int $id) => $query->where('document_category_id', $id))
            ->when($filters->from, fn (Builder $query, string $date) => $query->where('created_at', '>=', "{$date} 00:00:00"))
            ->when($filters->to, fn (Builder $query, string $date) => $query->where('created_at', '<=', "{$date} 23:59:59"))
            ->when($filters->search, fn (Builder $query, string $search) => $query->where(
                fn (Builder $match) => $match
                    ->where(fn (Builder $words) => $this->matchEveryWord($words, $search))
                    ->orWhereIn('requested_by', $matchingDoctorIds)
            ))
            ->orderBy('id', $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    private function matchEveryWord(Builder $query, string $search): void
    {
        foreach (preg_split('/\s+/', trim($search)) as $word) {
            // "!" escapes the wildcards the same way on MySQL and SQLite.
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word) . '%';

            $query->where(function (Builder $columns) use ($like) {
                foreach (['reference_number', 'title'] as $column) {
                    $columns->orWhereRaw("{$column} like ? escape '!'", [$like]);
                }
            });
        }
    }

    public function oldestIn(array $statuses, ?int $requesterId, int $limit): Collection
    {
        return $this->listed($requesterId)->whereIn('status', $statuses)->oldest('id')->limit($limit)->get();
    }

    public function latest(?int $requesterId, int $limit): Collection
    {
        return $this->listed($requesterId)->latest('id')->limit($limit)->get();
    }

    private function listed(?int $requesterId): Builder
    {
        return DocumentRequest::with(['requester', 'category'])
            ->when($requesterId !== null, fn (Builder $query) => $query->where('requested_by', $requesterId));
    }

    public function countByStatus(?int $requesterId): array
    {
        return DocumentRequest::toBase()
            ->when($requesterId !== null, fn ($query) => $query->where('requested_by', $requesterId))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    public function loadDetails(DocumentRequest $request, bool $withConversation): DocumentRequest
    {
        $request->load(['requester', 'category']);
        $request->load(['activities' => fn ($activities) => $activities
            ->when(! $withConversation, fn ($query) => $query->where('activity_type', ActivityType::StatusChange))
            ->with($withConversation ? ['user', 'attachments'] : ['user'])
            ->orderBy('id')]);

        return $request;
    }
}
