<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestAttachment extends Model
{
    use AppendOnly, HasPublicId;

    const UPDATED_AT = null;

    protected $guarded = ['id'];

    /** Storage locations never leave the server. */
    protected $hidden = ['storage_disk', 'storage_path'];

    public function request(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class, 'document_request_id');
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(RequestActivity::class, 'request_activity_id');
    }
}
