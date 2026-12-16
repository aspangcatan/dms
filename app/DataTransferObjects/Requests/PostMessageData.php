<?php

namespace App\DataTransferObjects\Requests;

use App\Models\DocumentRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;

final class PostMessageData
{
    /** @param list<UploadedFile> $attachments */
    public function __construct(
        public readonly DocumentRequest $request,
        public readonly User $sender,
        public readonly ?string $message,
        public readonly array $attachments = [],
    ) {
    }
}
