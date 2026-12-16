<?php

namespace App\Models;

use App\Enums\AuditAction;
use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use AppendOnly;

    const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'action' => AuditAction::class,
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
