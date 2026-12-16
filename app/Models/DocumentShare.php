<?php

namespace App\Models;

use App\Enums\AccessStatus;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Access lent by a grant holder. Never valid without that grant; see scopeCurrent(). */
class DocumentShare extends Model
{
    use HasPublicId;

    protected $guarded = ['id'];

    protected $casts = [
        'can_download' => 'boolean',
        'shared_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'status' => AccessStatus::class,
    ];

    public function grant(): BelongsTo
    {
        return $this->belongsTo(DocumentAccessGrant::class, 'document_access_grant_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(RequestDocument::class, 'request_document_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    /** Usable right now: the share itself and the grant behind it must both be current. */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query
            ->where($this->qualifyColumn('status'), AccessStatus::Active->value)
            ->whereNull($this->qualifyColumn('revoked_at'))
            ->where($this->qualifyColumn('expires_at'), '>', now())
            ->whereHas('grant', fn (Builder $grant) => $grant->current());
    }
}
