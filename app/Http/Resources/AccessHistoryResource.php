<?php

namespace App\Http\Resources;

use App\Enums\AccessStatus;
use App\Models\DocumentShare;
use App\Services\DocumentAccessService;
use Illuminate\Http\Resources\Json\JsonResource;

/** One grant with everything that happened to it. For staff only: it contains reasons. */
class AccessHistoryResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'status' => app(DocumentAccessService::class)->statusOf($this->resource)->value,
            'granted_by' => $this->granter?->name ?? 'Former user',
            'granted_at' => $this->granted_at->toIso8601String(),
            'expires_at' => $this->expires_at->toIso8601String(),
            'extensions' => $this->extensions->map(fn ($extension) => [
                'id' => $extension->id,
                'from' => $extension->previous_expires_at->toIso8601String(),
                'to' => $extension->new_expires_at->toIso8601String(),
                'reason' => $extension->reason,
                'by' => $extension->extender?->name ?? 'Former user',
                'at' => $extension->created_at->toIso8601String(),
            ])->all(),
            'shares' => $this->shares->sortByDesc('id')->values()->map(function (DocumentShare $share) use ($request) {
                $status = app(DocumentAccessService::class)->statusOfShare($share);

                return [
                    'id' => $share->public_id,
                    'recipient' => $share->recipient?->name ?? 'Former user',
                    'shared_at' => $share->shared_at->toIso8601String(),
                    'expires_at' => $share->expires_at->toIso8601String(),
                    'status' => $status->value,
                    'revoked' => $share->revoked_at === null ? null : [
                        'by' => $share->revoker?->name ?? 'Former user',
                        'at' => $share->revoked_at->toIso8601String(),
                        'reason' => $share->revocation_reason,
                    ],
                    'can_stop' => $status === AccessStatus::Active && $request->user()->can('revoke', $share),
                ];
            })->all(),
            'revoked' => $this->revoked_at === null ? null : [
                'by' => $this->revoker?->name ?? 'Former user',
                'at' => $this->revoked_at->toIso8601String(),
                'reason' => $this->revocation_reason,
            ],
        ];
    }
}
