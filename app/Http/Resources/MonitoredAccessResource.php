<?php

namespace App\Http\Resources;

use App\Enums\AccessStatus;
use App\Services\DocumentAccessService;
use Illuminate\Http\Resources\Json\JsonResource;

/** One doctor's access to one document, for staff. Never add file details: administrators see this too. */
class MonitoredAccessResource extends JsonResource
{
    public function toArray($request): array
    {
        $status = app(DocumentAccessService::class)->statusOf($this->resource);

        return [
            'id' => $this->id,
            'title' => $this->document->title,
            'category' => $this->document->category->name,
            'reference_number' => $this->document->request->reference_number,
            'doctor' => $this->user?->name ?? 'Former user',
            'granted_at' => $this->granted_at->toIso8601String(),
            'ends_at' => ($status === AccessStatus::Revoked ? $this->revoked_at : $this->expires_at)->toIso8601String(),
            'ends_soon' => $status === AccessStatus::Active && $this->expires_at->lessThanOrEqualTo(DocumentAccessService::soon()),
            'status' => match (true) {
                $status !== AccessStatus::Active => $status->value,
                $this->document->restricted_at !== null => 'blocked',
                ! $this->document->is_published => 'unpublished',
                default => 'active',
            },
            'shares' => $this->shares_count,
        ];
    }
}
