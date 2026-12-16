<?php

namespace App\DataTransferObjects\Access;

use App\Models\DocumentAccessGrant;
use App\Models\DocumentShare;
use Carbon\CarbonInterface;

/** What a doctor may do with one document right now, and through which record. */
final class DocumentAccess
{
    private function __construct(
        public readonly ?DocumentAccessGrant $grant,
        public readonly ?DocumentShare $share,
        public readonly bool $canDownload,
        public readonly bool $canShare,
        public readonly CarbonInterface $expiresAt,
    ) {
    }

    public static function throughGrant(DocumentAccessGrant $grant, bool $canShare): self
    {
        return new self($grant, null, $grant->can_download, $canShare, $grant->expires_at);
    }

    public static function throughShare(DocumentShare $share): self
    {
        return new self(
            null,
            $share,
            $share->can_download && $share->grant->can_download,
            false,
            $share->expires_at->min($share->grant->expires_at),
        );
    }
}
