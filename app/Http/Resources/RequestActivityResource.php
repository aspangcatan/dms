<?php

namespace App\Http\Resources;

use App\Enums\ActivityType;
use App\Enums\Permission;
use Illuminate\Http\Resources\Json\JsonResource;

class RequestActivityResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'is_message' => $this->activity_type === ActivityType::Message,
            'message' => $this->message,
            'reason' => $this->metadata['reason'] ?? ($request->user()->can(Permission::RequestsViewAll->value) ? $this->metadata['staff_reason'] ?? null : null),
            'sender' => $this->user_id === null ? 'System' : ($this->user?->name ?? 'Former user'),
            'sender_role' => $this->user?->role?->label(),
            'is_mine' => $this->user_id !== null && (int) $this->user_id === $request->user()->id,
            'created_at' => $this->created_at->toIso8601String(),
            'attachments' => $this->relationLoaded('attachments') ? RequestAttachmentResource::collection($this->attachments) : [],
        ];
    }
}
