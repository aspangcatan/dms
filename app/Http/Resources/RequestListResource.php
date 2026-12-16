<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RequestListResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'reference_number' => $this->reference_number,
            'patient_name' => $this->patient_name,
            'patient_hospital_number' => $this->patient_hospital_number,
            'category' => $this->category->name,
            'document_requested' => $this->document_requested,
            'requester' => $this->requester?->name ?? 'Former user',
            'status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'submitted_at' => $this->created_at->toIso8601String(),
        ];
    }
}
