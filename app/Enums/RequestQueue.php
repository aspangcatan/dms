<?php

namespace App\Enums;

use App\Enums\RequestStatus as Status;

/** Tabs of the request list. */
enum RequestQueue: string
{
    case All = 'all';
    case Incoming = 'incoming';
    case Verification = 'verification';
    case Processing = 'processing';
    case Published = 'published';
    case Finished = 'finished';

    /** @return list<Status> */
    public function statuses(): array
    {
        return match ($this) {
            self::All => Status::cases(),
            self::Incoming => [Status::Submitted],
            self::Verification => [Status::Received, Status::UnderVerification, Status::ForClarification],
            self::Processing => [Status::Approved, Status::Processing],
            self::Published => [Status::DocumentPublished],
            self::Finished => [Status::Completed, Status::Closed, Status::Rejected, Status::Cancelled],
        };
    }

    /** Work still to be done is listed oldest first, so nothing waits unseen. */
    public function oldestFirst(): bool
    {
        return in_array($this, [self::Incoming, self::Verification, self::Processing], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::All => 'All',
            self::Incoming => 'New',
            self::Verification => 'Verification',
            self::Processing => 'Processing',
            self::Published => 'Published',
            self::Finished => 'Finished',
        };
    }
}
