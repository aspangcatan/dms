<?php

namespace App\Enums;

/** Message is the only type people write; all others are recorded by the system. */
enum ActivityType: string
{
    case Message = 'message';
    case StatusChange = 'status_change';
    case DocumentUpload = 'document_upload';
    case DocumentPublished = 'document_published';
    case AccessGranted = 'access_granted';
    case AccessExtended = 'access_extended';
    case AccessRevoked = 'access_revoked';
    case AccessExpired = 'access_expired';
    case DocumentShared = 'document_shared';
    case ShareRevoked = 'share_revoked';
    case SystemEvent = 'system_event';
}
