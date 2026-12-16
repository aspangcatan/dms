<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestDocumentVersion extends Model
{
    use AppendOnly;

    public $timestamps = false;

    protected $guarded = ['id'];

    /** Storage locations never leave the server. */
    protected $hidden = ['storage_disk', 'storage_path'];

    protected $casts = [
        'version' => 'integer',
        'file_size' => 'integer',
        'uploaded_at' => 'datetime',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(RequestDocument::class, 'request_document_id');
    }
}
