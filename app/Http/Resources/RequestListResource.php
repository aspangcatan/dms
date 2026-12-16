<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RequestListResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'reference_number' => $this->reference_number,
            'title' => $this->title,
            'category' => $this->category->name,
            'requester' => $this->requester?->name ?? 'Former user',
            'status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'submitted_at' => $this->created_at->toIso8601String(),
        ];
    }
}
