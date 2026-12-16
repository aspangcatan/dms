<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RequestDetailResource extends JsonResource
{
    public function toArray($request): array
    {
        return (new RequestListResource($this->resource))->toArray($request) + [
            'requester_designation' => $this->requester?->designation_title,
            'patient' => [
                'hospital_number' => $this->patient_hospital_number,
                'last_name' => $this->patient_last_name,
                'first_name' => $this->patient_first_name,
                'middle_name' => $this->patient_middle_name,
                'suffix' => $this->patient_suffix,
                'birthdate' => $this->patient_birthdate?->format('Y-m-d'),
            ],
            'purpose' => $this->purpose,
            'remarks' => $this->remarks,
            'rejection_reason' => $this->rejection_reason,
            'cancellation_reason' => $this->cancellation_reason,
        ];
    }
}
