<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** One logical document. Its files are versions, so replacing a scan keeps existing access. */
class RequestDocument extends Model
{
    use HasFactory, HasPublicId;

    protected $fillable = ['document_category_id', 'title', 'description'];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'restricted_at' => 'datetime',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class, 'document_request_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'document_category_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(RequestDocumentVersion::class);
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(RequestDocumentVersion::class)->ofMany('version', 'max');
    }

    public function grants(): HasMany
    {
        return $this->hasMany(DocumentAccessGrant::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(DocumentShare::class);
    }

    /** Published, not restricted, and has a file. Says nothing about who may open it. */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query
            ->where($this->qualifyColumn('is_published'), true)
            ->whereNull($this->qualifyColumn('restricted_at'))
            ->whereHas('versions');
    }
}
