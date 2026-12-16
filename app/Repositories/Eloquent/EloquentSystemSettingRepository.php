<?php

namespace App\Repositories\Eloquent;

use App\Models\SystemSetting;
use App\Repositories\Contracts\SystemSettingRepository;

class EloquentSystemSettingRepository implements SystemSettingRepository
{
    public function find(string $key): mixed
    {
        return SystemSetting::where('setting_key', $key)->first()?->setting_value;
    }

    public function save(string $key, mixed $value, int $updatedBy): void
    {
        SystemSetting::updateOrCreate(['setting_key' => $key], ['setting_value' => $value, 'updated_by' => $updatedBy]);
    }
}
