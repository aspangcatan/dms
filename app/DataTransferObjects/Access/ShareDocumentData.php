<?php

namespace App\DataTransferObjects\Access;

use App\Models\RequestDocument;
use App\Models\User;

final class ShareDocumentData
{
    public function __construct(
        public readonly RequestDocument $document,
        public readonly User $owner,
        public readonly User $recipient,
        public readonly int $days,
        public readonly bool $canDownload,
    ) {
    }
}
