<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/** Never add the storage disk, path or checksum here. */
class RequestAttachmentResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->original_filename,
            'size' => $this->file_size,
        ];
    }
}
