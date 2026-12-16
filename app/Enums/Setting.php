<?php

namespace App\Enums;

/** Keys of system_settings, with the value used until an administrator changes it. */
enum Setting: string
{
    case DurationChoices = 'duration_choices';
    case MaxAccessDays = 'max_access_days';
    case AllowCustomDuration = 'allow_custom_duration';
    case AllowExtension = 'allow_extension';
    case CountCalendarDays = 'count_calendar_days';
    case SharingEnabled = 'sharing_enabled';
    case DefaultCanDownload = 'default_can_download';
    case DefaultCanShare = 'default_can_share';
    case ExpiryReminderDays = 'expiry_reminder_days';
    case MaxUploadMb = 'max_upload_mb';

    public function default(): int|bool|array
    {
        return match ($this) {
            self::DurationChoices => [1, 3, 5, 7, 15, 30],
            self::MaxAccessDays => 30,
            self::AllowCustomDuration, self::AllowExtension, self::CountCalendarDays,
            self::SharingEnabled, self::DefaultCanShare => true,
            self::DefaultCanDownload => false,
            self::ExpiryReminderDays => 1,
            self::MaxUploadMb => 20,
        };
    }
}
