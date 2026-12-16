<?php

namespace App\Models;

use App\Enums\AccessStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The requesting doctor's own access to a document. Written only by DocumentAccessService. */
class DocumentAccessGrant extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'can_download' => 'boolean',
        'can_share' => 'boolean',
        'granted_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'expiry_reminded_at' => 'datetime',
        'status' => AccessStatus::class,
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(RequestDocument::class, 'request_document_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function granter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(DocumentShare::class)->chaperone('grant');
    }

    public function extensions(): HasMany
    {
        return $this->hasMany(DocumentAccessExtension::class);
    }

    /** Usable right now. Compares with the clock, so a stale status never grants access. */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query
            ->where($this->qualifyColumn('status'), AccessStatus::Active->value)
            ->whereNull($this->qualifyColumn('revoked_at'))
            ->where($this->qualifyColumn('expires_at'), '>', now());
    }
}
