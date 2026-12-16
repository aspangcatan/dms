<?php

namespace App\Enums;

/** Lifecycle of a request. Independent of AccessStatus: neither ever changes the other. */
enum RequestStatus: string
{
    case Submitted = 'submitted';
    case Received = 'received';
    case UnderVerification = 'under_verification';
    case ForClarification = 'for_clarification';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Processing = 'processing';
    case DocumentPublished = 'document_published';
    case Completed = 'completed';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    /** @return list<self> */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Submitted => [self::Received, self::Cancelled],
            self::Received => [self::UnderVerification, self::Cancelled],
            self::UnderVerification => [self::ForClarification, self::Approved, self::Rejected, self::Cancelled],
            self::ForClarification => [self::UnderVerification, self::Cancelled],
            self::Approved => [self::Processing],
            self::Processing => [self::DocumentPublished],
            self::DocumentPublished => [self::Completed],
            self::Completed => [self::Closed, self::UnderVerification],
            self::Closed, self::Rejected => [self::UnderVerification],
            self::Cancelled => [],
        };
    }

    public function canBecome(self $next): bool
    {
        return in_array($next, $this->nextStatuses(), true);
    }

    /** Whether people can still write in the conversation and correct details. */
    public function isOpen(): bool
    {
        return ! in_array($this, [self::Closed, self::Rejected, self::Cancelled], true);
    }

    /** New documents, and publishing one for the first time. */
    public function acceptsUploads(): bool
    {
        return in_array($this, [self::Processing, self::DocumentPublished], true);
    }

    /** A wrong scan can still be corrected after the request is finished, because access may still be running. */
    public function acceptsReplacements(): bool
    {
        return $this->acceptsUploads() || in_array($this, [self::Completed, self::Closed], true);
    }

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }
}
