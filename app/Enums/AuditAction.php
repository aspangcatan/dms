<?php

namespace App\Enums;

enum AuditAction: string
{
    case LoggedIn = 'auth.login';
    case LoggedOut = 'auth.logout';
    case LoginFailed = 'auth.login_failed';
    case LoginRefused = 'auth.login_refused';
    case CategoryCreated = 'category.created';
    case CategoryUpdated = 'category.updated';
    case CategoryDeleted = 'category.deleted';
    case PermissionsUpdated = 'permissions.updated';
    case SettingsUpdated = 'settings.updated';
    case RequestCreated = 'request.created';
    case RequestStatusChanged = 'request.status_changed';
    case AttachmentUploaded = 'attachment.uploaded';
    case AttachmentViewed = 'attachment.viewed';
    case DocumentUploaded = 'document.uploaded';
    case DocumentReplaced = 'document.replaced';
    case DocumentDetailsUpdated = 'document.details_updated';
    case DocumentPublished = 'document.published';
    case DocumentUnpublished = 'document.unpublished';
    case DocumentRestricted = 'document.restricted';
    case DocumentUnrestricted = 'document.unrestricted';
    case DocumentPreviewed = 'document.previewed';
    case DocumentViewed = 'document.viewed';
    case DocumentDownloaded = 'document.downloaded';
    case AccessRefused = 'access.refused';
    case AccessGranted = 'access.granted';
    case AccessExtended = 'access.extended';
    case AccessRevoked = 'access.revoked';
    case AccessExpired = 'access.expired';
    case DocumentShared = 'share.created';
    case ShareRevoked = 'share.revoked';
    case ShareExpired = 'share.expired';
    case ShareIssueReported = 'share.issue_reported';

    public function label(): string
    {
        return match ($this) {
            self::LoggedIn => 'Signed in',
            self::LoggedOut => 'Signed out',
            self::LoginFailed => 'Failed sign-in',
            self::LoginRefused => 'Sign-in refused',
            self::CategoryCreated => 'Category added',
            self::CategoryUpdated => 'Category changed',
            self::CategoryDeleted => 'Category deleted',
            self::PermissionsUpdated => 'Permissions changed',
            self::SettingsUpdated => 'Settings changed',
            self::RequestCreated => 'Request submitted',
            self::RequestStatusChanged => 'Request status changed',
            self::AttachmentUploaded => 'Message file added',
            self::AttachmentViewed => 'Message file opened',
            self::DocumentUploaded => 'Document uploaded',
            self::DocumentReplaced => 'Document file replaced',
            self::DocumentDetailsUpdated => 'Document details changed',
            self::DocumentPublished => 'Document published',
            self::DocumentUnpublished => 'Document unpublished',
            self::DocumentRestricted => 'Document blocked',
            self::DocumentUnrestricted => 'Document block lifted',
            self::DocumentPreviewed => 'Document checked by staff',
            self::DocumentViewed => 'Document opened',
            self::DocumentDownloaded => 'Document downloaded',
            self::AccessRefused => 'Access refused',
            self::AccessGranted => 'Access given',
            self::AccessExtended => 'Access extended',
            self::AccessRevoked => 'Access revoked',
            self::AccessExpired => 'Access ended',
            self::DocumentShared => 'Document shared',
            self::ShareRevoked => 'Sharing stopped',
            self::ShareExpired => 'Shared access ended',
            self::ShareIssueReported => 'Problem reported',
        };
    }
}
