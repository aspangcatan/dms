<?php

namespace App\DataTransferObjects\Documents;

use App\Models\RequestDocument;
use App\Models\User;

final class PublishDocumentData
{
    /** @param int|null $days not needed when the doctor still has active access */
    public function __construct(
        public readonly RequestDocument $document,
        public readonly User $publisher,
        public readonly ?int $days,
        public readonly bool $canDownload,
        public readonly bool $canShare,
    ) {
    }
}
