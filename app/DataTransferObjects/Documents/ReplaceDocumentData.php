<?php

namespace App\DataTransferObjects\Documents;

use App\Models\RequestDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;

final class ReplaceDocumentData
{
    public function __construct(
        public readonly RequestDocument $document,
        public readonly User $uploader,
        public readonly UploadedFile $file,
        public readonly string $reason,
    ) {
    }
}
