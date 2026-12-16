<?php

namespace App\Repositories\Eloquent;

use App\DataTransferObjects\Audit\AuditFilters;
use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentCategory;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\RequestAttachment;
use App\Models\RequestDocument;
use App\Models\User;
use App\Repositories\Contracts\AuditLogRepository;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class EloquentAuditLogRepository implements AuditLogRepository
{
    public function create(array $attributes): AuditLog
    {
        return AuditLog::create($attributes);
    }

    public function countSince(User $user, AuditAction $action, CarbonInterface $since): int
    {
        return AuditLog::where('user_id', $user->id)->where('action', $action)->where('created_at', '>=', $since)->count();
    }

    public function paginate(AuditFilters $filters, ?array $userIds, int $perPage = 30): LengthAwarePaginator
    {
        return AuditLog::query()
            ->when($filters->action, fn (Builder $query, AuditAction $action) => $query->where('action', $action))
            ->when($userIds !== null, fn (Builder $query) => $query->whereIn('user_id', $userIds))
            ->when($filters->reference, fn (Builder $query, string $reference) => $this->aboutRequest($query, $reference))
            ->when($filters->from, fn (Builder $query, string $date) => $query->where('created_at', '>=', "{$date} 00:00:00"))
            ->when($filters->to, fn (Builder $query, string $date) => $query->where('created_at', '<=', "{$date} 23:59:59"))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** The request itself, its files, and all access to its documents. */
    private function aboutRequest(Builder $query, string $reference): void
    {
        $requests = DocumentRequest::where('reference_number', trim($reference))->select('id');
        $documents = RequestDocument::whereIn('document_request_id', $requests)->select('id');

        $query->where(function (Builder $match) use ($requests, $documents) {
            foreach ([
                'document_request' => $requests,
                'request_document' => $documents,
                'request_attachment' => RequestAttachment::whereIn('document_request_id', $requests)->select('id'),
                'document_access_grant' => DocumentAccessGrant::whereIn('request_document_id', $documents)->select('id'),
                'document_share' => DocumentShare::whereIn('request_document_id', $documents)->select('id'),
            ] as $type => $ids) {
                $match->orWhere(fn (Builder $entry) => $entry->where('entity_type', $type)->whereIn('entity_id', $ids));
            }
        });
    }

    public function describeSubjects(Collection $logs): array
    {
        $document = fn (?RequestDocument $document) => ['title' => $document->title, 'reference_number' => $document->request->reference_number];
        $types = [
            'document_request' => [DocumentRequest::query(), fn (DocumentRequest $row) => ['title' => $row->title, 'reference_number' => $row->reference_number]],
            'request_document' => [RequestDocument::with('request'), $document],
            'request_attachment' => [RequestAttachment::with('request'), fn (RequestAttachment $row) => ['title' => 'Attached file', 'reference_number' => $row->request->reference_number]],
            'document_access_grant' => [DocumentAccessGrant::with('document.request'), fn (DocumentAccessGrant $row) => $document($row->document)],
            'document_share' => [DocumentShare::with('document.request'), fn (DocumentShare $row) => $document($row->document)],
            'document_category' => [DocumentCategory::query(), fn (DocumentCategory $row) => ['title' => $row->name, 'reference_number' => null]],
        ];
        $subjects = [];

        foreach ($logs->whereNotNull('entity_id')->groupBy('entity_type') as $type => $entries) {
            [$query, $describe] = $types[$type] ?? [null, null];
            $query?->whereKey($entries->pluck('entity_id')->unique()->all())->get()
                ->each(function (Model $row) use (&$subjects, $type, $describe) {
                    $subjects["{$type}:{$row->getKey()}"] = $describe($row);
                });
        }

        return $subjects;
    }
}
