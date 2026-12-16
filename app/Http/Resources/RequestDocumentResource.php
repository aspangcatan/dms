<?php

namespace App\Http\Resources;

use App\Enums\AccessStatus;
use App\Enums\Permission;
use App\Services\DocumentAccessService;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A document on the request page. File names and versions are only for staff who
 * manage documents; reasons and access history are only for staff. Never add the
 * storage disk, path or checksum here.
 */
class RequestDocumentResource extends JsonResource
{
    public function toArray($request): array
    {
        $service = app(DocumentAccessService::class);
        $user = $request->user();
        $manages = $user->can('preview', $this->resource);
        $isStaff = $user->can(Permission::RequestsViewAll->value);
        $access = $service->getDocumentAccess($user, $this->resource);
        $grant = $this->grants->first();
        $status = $grant ? $service->statusOf($grant) : AccessStatus::Pending;
        $isRunning = $status === AccessStatus::Active;

        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'description' => $this->description,
            'category_id' => $this->document_category_id,
            'category' => $this->category->name,
            'is_published' => $this->is_published,
            'published_at' => $this->published_at?->toIso8601String(),
            'access' => [
                'status' => $status->value,
                'expires_at' => $grant?->expires_at->toIso8601String(),
                'can_download' => (bool) $grant?->can_download,
                'can_share' => (bool) $grant?->can_share,
            ],
            'can_open' => $access !== null,
            'can_download' => (bool) $access?->canDownload,
            'needs_access' => $manages && ! $isRunning,
            'is_restricted' => $this->restricted_at !== null,
            'restriction_reason' => $isStaff ? $this->restriction_reason : null,
            'can_extend' => $isRunning && $user->can('extendAccess', $this->resource),
            'can_revoke' => $isRunning && $user->can('revokeAccess', $this->resource),
            'can_restrict' => $this->published_at !== null && $user->can('restrict', $this->resource),
            'history' => $isStaff ? AccessHistoryResource::collection($this->grants) : null,
            'default_days' => $manages ? $this->category->access_days : null,
            'versions' => $manages ? $this->versions->map(fn ($version) => [
                'version' => $version->version,
                'filename' => $version->original_filename,
                'size' => $version->file_size,
                'reason' => $version->replacement_reason,
                'uploaded_by' => $version->uploader?->name ?? 'Former user',
                'uploaded_at' => $version->uploaded_at->toIso8601String(),
            ])->all() : [],
        ];
    }
}
