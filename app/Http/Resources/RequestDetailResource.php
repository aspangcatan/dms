<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RequestDetailResource extends JsonResource
{
    public function toArray($request): array
    {
        return (new RequestListResource($this->resource))->toArray($request) + [
            'category_id' => $this->document_category_id,
            'requester_designation' => $this->requester?->designation_title,
            'additional_information' => $this->additional_information,
            'rejection_reason' => $this->rejection_reason,
            'cancellation_reason' => $this->cancellation_reason,
        ];
    }
}
