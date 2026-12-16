<?php

namespace App\Http\Requests\Documents;

use App\Enums\Setting;
use App\Rules\SafeMedicalFile;
use App\Services\SettingsService;

/** One scanned file, for uploading and replacing. */
final class FileRules
{
    public static function rules(SettingsService $settings): array
    {
        return ['file' => ['bail', 'required', new SafeMedicalFile(), 'file', 'max:' . $settings->get(Setting::MaxUploadMb) * 1024]];
    }

    public static function messages(SettingsService $settings): array
    {
        return [
            'file.required' => 'Choose a file.',
            'file.max' => "The file can be up to {$settings->get(Setting::MaxUploadMb)} MB.",
        ];
    }
}
