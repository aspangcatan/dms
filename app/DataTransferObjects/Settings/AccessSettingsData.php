<?php

namespace App\DataTransferObjects\Settings;

use App\Enums\Setting;

/** Everything on the access settings page. */
final class AccessSettingsData
{
    /** @param list<int> $durationChoices */
    public function __construct(
        public readonly array $durationChoices,
        public readonly int $maxAccessDays,
        public readonly bool $allowCustomDuration,
        public readonly bool $allowExtension,
        public readonly bool $countCalendarDays,
        public readonly bool $sharingEnabled,
        public readonly bool $defaultCanDownload,
        public readonly bool $defaultCanShare,
        public readonly int $expiryReminderDays,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $choices = array_values(array_unique(array_map('intval', $data['duration_choices'])));
        sort($choices);

        return new self(
            $choices,
            (int) $data['max_access_days'],
            (bool) $data['allow_custom_duration'],
            (bool) $data['allow_extension'],
            (bool) $data['count_calendar_days'],
            (bool) $data['sharing_enabled'],
            (bool) $data['default_can_download'],
            (bool) $data['default_can_share'],
            (int) $data['expiry_reminder_days'],
        );
    }

    /** @return array<string, int|bool|array> by setting key */
    public function toSettings(): array
    {
        return [
            Setting::DurationChoices->value => $this->durationChoices,
            Setting::MaxAccessDays->value => $this->maxAccessDays,
            Setting::AllowCustomDuration->value => $this->allowCustomDuration,
            Setting::AllowExtension->value => $this->allowExtension,
            Setting::CountCalendarDays->value => $this->countCalendarDays,
            Setting::SharingEnabled->value => $this->sharingEnabled,
            Setting::DefaultCanDownload->value => $this->defaultCanDownload,
            Setting::DefaultCanShare->value => $this->defaultCanShare,
            Setting::ExpiryReminderDays->value => $this->expiryReminderDays,
        ];
    }
}
