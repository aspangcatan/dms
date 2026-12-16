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
}
