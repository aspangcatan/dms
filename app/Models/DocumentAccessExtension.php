<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentAccessExtension extends Model
{
    use AppendOnly;

    const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'previous_expires_at' => 'datetime',
        'new_expires_at' => 'datetime',
    ];

    public function extender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'extended_by');
    }

    public function grant(): BelongsTo
    {
        return $this->belongsTo(DocumentAccessGrant::class, 'document_access_grant_id');
    }
}
