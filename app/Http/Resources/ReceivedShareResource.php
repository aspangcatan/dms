<?php

namespace App\Http\Resources;

use App\Enums\AccessStatus;
use App\Services\DocumentAccessService;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of Shared with Me. The recipient may not open the request, so nothing
 * about it is here, and the document's id is given only while it can be opened.
 */
class ReceivedShareResource extends JsonResource
{
    public function toArray($request): array
    {
        $status = app(DocumentAccessService::class)->statusOfShare($this->resource);

        return [
            'id' => $this->public_id,
            'title' => $this->document->title,
            'category' => $this->document->category->name,
            'shared_by' => $this->owner?->name ?? 'Former user',
            'shared_at' => $this->shared_at->toIso8601String(),
            'expires_at' => $this->expires_at->toIso8601String(),
            // Still "active" but not usable: the document is taken down or blocked, or the sharing doctor lost access.
            'status' => $status === AccessStatus::Active && ! $this->is_usable ? 'unavailable' : $status->value,
            'document_id' => $this->is_usable ? $this->document->public_id : null,
        ];
    }
}
