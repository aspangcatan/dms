<?php

namespace App\Services;

use App\DataTransferObjects\Settings\AccessSettingsData;
use App\Enums\AuditAction;
use App\Enums\Setting;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Repositories\Contracts\DocumentCategoryRepository;
use App\Repositories\Contracts\SystemSettingRepository;
use Illuminate\Support\Facades\DB;

class SettingsService
{
    public function __construct(
        private readonly SystemSettingRepository $settings,
        private readonly DocumentCategoryRepository $categories,
        private readonly AuditService $audit,
    ) {
    }

    public function get(Setting $setting): int|bool|array
    {
        return $this->settings->find($setting->value) ?? $setting->default();
    }

    /** For choosing days on a page, and for showing the date they lead to before saving. */
    public function durationOptions(): array
    {
        return [
            'choices' => $this->get(Setting::DurationChoices),
            'allow_custom' => $this->get(Setting::AllowCustomDuration),
            'allow_extension' => $this->get(Setting::AllowExtension),
            'max_days' => $this->get(Setting::MaxAccessDays),
            'calendar_days' => $this->get(Setting::CountCalendarDays),
            'now' => now()->toIso8601String(),
        ];
    }

    public function accessSettings(): AccessSettingsData
    {
        return new AccessSettingsData(
            $this->get(Setting::DurationChoices),
            $this->get(Setting::MaxAccessDays),
            $this->get(Setting::AllowCustomDuration),
            $this->get(Setting::AllowExtension),
            $this->get(Setting::CountCalendarDays),
            $this->get(Setting::SharingEnabled),
            $this->get(Setting::DefaultCanDownload),
            $this->get(Setting::DefaultCanShare),
            $this->get(Setting::ExpiryReminderDays),
        );
    }

    /** Applies to access given, extended or shared from now on. Access already given keeps its end date. */
    public function saveAccessSettings(AccessSettingsData $data, User $actor): void
    {
        DB::transaction(function () use ($data, $actor) {
            $longest = $this->categories->withLongestAccess();

            if ($longest !== null && $longest->access_days > $data->maxAccessDays) {
                throw new BusinessRuleException("The category \"{$longest->name}\" gives {$longest->access_days} days. Shorten it first, or allow at least {$longest->access_days} days.");
            }

            $before = $this->accessSettings()->toSettings();
            $changed = array_filter($data->toSettings(), fn ($value, string $key) => $value !== $before[$key], ARRAY_FILTER_USE_BOTH);

            foreach ($changed as $key => $value) {
                $this->settings->save($key, $value, $actor->id);
            }

            if ($changed !== []) {
                $this->audit->record(AuditAction::SettingsUpdated, $actor, null, [
                    'before' => array_intersect_key($before, $changed),
                    'after' => $changed,
                ]);
            }
        });
    }
}
