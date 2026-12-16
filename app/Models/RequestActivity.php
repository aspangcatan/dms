<?php

namespace App\Models;

use App\Enums\ActivityType;
use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RequestActivity extends Model
{
    use AppendOnly;

    const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'activity_type' => ActivityType::class,
        'metadata' => 'array',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class, 'document_request_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(RequestAttachment::class);
    }
}
