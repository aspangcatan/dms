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
    case RequestCreated = 'request.created';
    case RequestStatusChanged = 'request.status_changed';
    case RequestPatientCorrected = 'request.patient_corrected';
    case AttachmentUploaded = 'attachment.uploaded';
    case AttachmentViewed = 'attachment.viewed';
    case AccessRefused = 'access.refused';
    case AccessGranted = 'access.granted';
    case AccessExtended = 'access.extended';
    case AccessRevoked = 'access.revoked';
    case AccessExpired = 'access.expired';
    case DocumentShared = 'share.created';
    case ShareRevoked = 'share.revoked';
    case ShareExpired = 'share.expired';
}
