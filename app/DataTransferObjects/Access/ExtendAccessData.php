<?php

namespace App\DataTransferObjects\Access;

use App\Models\DocumentAccessGrant;
use App\Models\User;

/** $days is counted from today, not from the current expiry. */
final class ExtendAccessData
{
    public function __construct(
        public readonly DocumentAccessGrant $grant,
        public readonly User $extendedBy,
        public readonly int $days,
        public readonly string $reason,
    ) {
    }
}
