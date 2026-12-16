<?php

namespace App\Services;

use App\Enums\Setting;
use App\Repositories\Contracts\SystemSettingRepository;

class SettingsService
{
    public function __construct(private readonly SystemSettingRepository $settings)
    {
    }

    public function get(Setting $setting): int|bool|array
    {
        return $this->settings->find($setting->value) ?? $setting->default();
    }
}
