<?php

namespace App\DataTransferObjects\Documents;

use App\Models\DocumentRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;

final class UploadDocumentData
{
    public function __construct(
        public readonly DocumentRequest $request,
        public readonly User $uploader,
        public readonly DocumentDetailsData $details,
        public readonly UploadedFile $file,
    ) {
    }
}
