<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DocumentCategoryResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'access_days' => $this->access_days,
            'is_active' => $this->is_active,
            'requests_count' => $this->requests_count,
            'can_delete' => $this->requests_count === 0 && $this->documents_count === 0,
        ];
    }
}
