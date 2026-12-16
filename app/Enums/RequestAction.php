<?php

namespace App\Enums;

use App\Enums\RequestStatus as Status;

/**
 * What people can do to a request. The browser names an action, never a
 * status, and each action fixes where it starts, where it ends and who may do it.
 */
enum RequestAction: string
{
    case Receive = 'receive';
    case StartVerification = 'start_verification';
    case RequestClarification = 'request_clarification';
    case ResumeVerification = 'resume_verification';
    case Approve = 'approve';
    case Reject = 'reject';
    case StartProcessing = 'start_processing';
    case MarkPublished = 'mark_published';
    case Complete = 'complete';
    case Close = 'close';
    case Reopen = 'reopen';
    case Cancel = 'cancel';

    /** @return list<Status> */
    public function allowedFrom(): array
    {
        return match ($this) {
            self::Receive => [Status::Submitted],
            self::StartVerification => [Status::Received],
            self::RequestClarification, self::Approve, self::Reject => [Status::UnderVerification],
            self::ResumeVerification => [Status::ForClarification],
            self::StartProcessing => [Status::Approved],
            self::MarkPublished => [Status::Processing],
            self::Complete => [Status::DocumentPublished],
            self::Close => [Status::Completed],
            self::Reopen => [Status::Rejected, Status::Completed, Status::Closed],
            self::Cancel => [Status::Submitted, Status::Received, Status::UnderVerification, Status::ForClarification],
        };
    }

    public function to(): Status
    {
        return match ($this) {
            self::Receive => Status::Received,
            self::StartVerification, self::ResumeVerification, self::Reopen => Status::UnderVerification,
            self::RequestClarification => Status::ForClarification,
            self::Approve => Status::Approved,
            self::Reject => Status::Rejected,
            self::StartProcessing => Status::Processing,
            self::MarkPublished => Status::DocumentPublished,
            self::Complete => Status::Completed,
            self::Close => Status::Closed,
            self::Cancel => Status::Cancelled,
        };
    }

    public function permission(): Permission
    {
        return match ($this) {
            self::Approve, self::Reject => Permission::RequestsDecide,
            self::Reopen => Permission::RequestsReopen,
            self::Cancel => Permission::RequestsCancelOwn,
            default => Permission::RequestsProcess,
        };
    }

    /** Prefix of the _by and _at columns that record this action, if it has them. */
    public function recordedAs(): ?string
    {
        return match ($this) {
            self::Receive => 'received',
            self::StartVerification => 'verified',
            self::Approve => 'approved',
            self::Reject => 'rejected',
            self::Complete => 'completed',
            self::Close => 'closed',
            self::Cancel => 'cancelled',
            default => null,
        };
    }

    public function needsReason(): bool
    {
        return in_array($this, [self::RequestClarification, self::Reject, self::Reopen], true);
    }

    /** Label of the text box shown with the action, or null when it takes no text. */
    public function reasonLabel(): ?string
    {
        return match ($this) {
            self::RequestClarification => 'What do you need from the doctor?',
            self::Reject => 'Reason for rejecting',
            self::Reopen => 'Reason for reopening',
            self::Cancel => 'Reason for cancelling (optional)',
            default => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Receive => 'Receive request',
            self::StartVerification => 'Start verification',
            self::RequestClarification => 'Ask for clarification',
            self::ResumeVerification => 'Resume verification',
            self::Approve => 'Approve',
            self::Reject => 'Reject',
            self::StartProcessing => 'Start processing',
            self::MarkPublished => 'Mark as published',
            self::Complete => 'Complete request',
            self::Close => 'Close request',
            self::Reopen => 'Reopen request',
            self::Cancel => 'Cancel request',
        };
    }

    /** How the timeline describes it afterwards. */
    public function summary(): string
    {
        return match ($this) {
            self::Receive => 'Request received by Medical Records.',
            self::StartVerification => 'Verification started.',
            self::RequestClarification => 'Clarification requested.',
            self::ResumeVerification => 'Verification resumed.',
            self::Approve => 'Request approved.',
            self::Reject => 'Request rejected.',
            self::StartProcessing => 'Processing started.',
            self::MarkPublished => 'Document published.',
            self::Complete => 'Request completed.',
            self::Close => 'Request closed.',
            self::Reopen => 'Request reopened.',
            self::Cancel => 'Request cancelled.',
        };
    }
}
