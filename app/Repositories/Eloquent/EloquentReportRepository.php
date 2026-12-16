<?php

namespace App\Repositories\Eloquent;

use App\DataTransferObjects\Reports\ReportFilters;
use App\Enums\AccessStatus;
use App\Enums\AuditAction;
use App\Enums\RequestStatus;
use App\Models\AuditLog;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Repositories\Contracts\ReportRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentReportRepository implements ReportRepository
{
    public function requestsByStatus(ReportFilters $filters): array
    {
        return $this->requests($filters)->toBase()
            ->selectRaw('status, count(*) as total')->groupBy('status')
            ->pluck('total', 'status')->map(fn ($total) => (int) $total)->all();
    }

    public function requestsByCategory(ReportFilters $filters): array
    {
        return $this->requests($filters)->toBase()
            ->join('document_categories', 'document_categories.id', '=', 'document_requests.document_category_id')
            ->selectRaw('document_categories.name, count(*) as total')
            ->groupBy('document_categories.id', 'document_categories.name')
            ->orderByDesc('total')->orderBy('document_categories.name')
            ->pluck('total', 'name')->map(fn ($total) => (int) $total)->all();
    }

    public function requestsByDoctor(ReportFilters $filters): array
    {
        return $this->requests($filters)->toBase()
            ->selectRaw('requested_by, count(*) as total')->groupBy('requested_by')
            ->orderByDesc('total')->orderBy('requested_by')
            ->pluck('total', 'requested_by')->map(fn ($total) => (int) $total)->all();
    }

    public function firstAccessTimes(ReportFilters $filters): Collection
    {
        return $this->requests($filters)->toBase()
            ->join('request_documents', 'request_documents.document_request_id', '=', 'document_requests.id')
            ->join('document_access_grants', 'document_access_grants.request_document_id', '=', 'request_documents.id')
            ->selectRaw('document_requests.created_at as submitted_at, min(document_access_grants.granted_at) as first_access_at')
            ->groupBy('document_requests.id', 'document_requests.created_at')
            ->get();
    }

    public function accessCounts(ReportFilters $filters): array
    {
        $grants = fn () => DocumentAccessGrant::whereBetween('granted_at', [$filters->from, $filters->to])->whereHas('document', $this->inCategory($filters));

        return [
            'given' => $grants()->count(),
            'open' => $grants()->current()->count(),
            'revoked' => $grants()->where('status', AccessStatus::Revoked->value)->count(),
            'shared' => DocumentShare::whereBetween('shared_at', [$filters->from, $filters->to])->whereHas('document', $this->inCategory($filters))->count(),
        ];
    }

    public function waitingNow(array $statuses): Collection
    {
        return DocumentRequest::toBase()
            ->whereIn('status', array_map(fn (RequestStatus $status) => $status->value, $statuses))
            ->selectRaw('status, count(*) as total, min(created_at) as oldest')
            ->groupBy('status')
            ->get();
    }

    public function activity(ReportFilters $filters, array $actions): Collection
    {
        return AuditLog::toBase()
            ->whereNotNull('user_id')
            ->whereBetween('created_at', [$filters->from, $filters->to])
            ->whereIn('action', array_map(fn (AuditAction $action) => $action->value, $actions))
            ->selectRaw('user_id, action, count(*) as total')
            ->groupBy('user_id', 'action')
            ->get();
    }

    private function requests(ReportFilters $filters): Builder
    {
        return DocumentRequest::whereBetween('document_requests.created_at', [$filters->from, $filters->to])
            ->when($filters->categoryId, fn (Builder $query, int $id) => $query->where('document_requests.document_category_id', $id));
    }

    private function inCategory(ReportFilters $filters): \Closure
    {
        return fn (Builder $document) => $document->when($filters->categoryId, fn (Builder $query, int $id) => $query->where('document_category_id', $id));
    }
}
