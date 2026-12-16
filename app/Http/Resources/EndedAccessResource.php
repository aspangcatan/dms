<?php

namespace App\Http\Resources;

use App\Enums\AccessStatus;
use App\Services\DocumentAccessService;
use Illuminate\Http\Resources\Json\JsonResource;

/** A doctor's own access that does not work now. Never add a link to the file or a staff reason. */
class EndedAccessResource extends JsonResource
{
    public function toArray($request): array
    {
        $status = app(DocumentAccessService::class)->statusOf($this->resource);

        return [
            'id' => $this->id,
            'title' => $this->document->title,
            'category' => $this->document->category->name,
            'reference_number' => $this->document->request->reference_number,
            // Still "active" here means the document was taken down or blocked.
            'status' => $status === AccessStatus::Active ? 'unavailable' : $status->value,
            'granted_at' => $this->granted_at->toIso8601String(),
            'ended_at' => ($status === AccessStatus::Revoked ? $this->revoked_at : $this->expires_at)->toIso8601String(),
        ];
    }
}
