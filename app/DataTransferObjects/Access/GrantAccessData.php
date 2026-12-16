<?php

namespace App\DataTransferObjects\Access;

use App\Models\RequestDocument;
use App\Models\User;

/** The recipient is not an input: it is always the doctor who made the request. */
final class GrantAccessData
{
    public function __construct(
        public readonly RequestDocument $document,
        public readonly User $grantedBy,
        public readonly int $days,
        public readonly bool $canDownload,
        public readonly bool $canShare,
    ) {
    }
}
