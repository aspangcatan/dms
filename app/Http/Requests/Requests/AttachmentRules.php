<?php

namespace App\Http\Requests\Requests;

use App\Enums\Setting;
use App\Rules\SafeMedicalFile;
use App\Services\SettingsService;

/** Shared by the request form and the conversation. */
final class AttachmentRules
{
    /** Three files at the 20 MB limit still fit in one 64 MB upload. */
    public const MAX_FILES = 3;

    public static function rules(SettingsService $settings): array
    {
        return [
            'attachments' => ['nullable', 'array', 'max:' . self::MAX_FILES],
            'attachments.*' => ['bail', new SafeMedicalFile(), 'file', 'max:' . $settings->get(Setting::MaxUploadMb) * 1024],
        ];
    }

    public static function messages(SettingsService $settings): array
    {
        return [
            'attachments.max' => 'Attach up to ' . self::MAX_FILES . ' files at a time.',
            'attachments.*.max' => "Each file can be up to {$settings->get(Setting::MaxUploadMb)} MB.",
        ];
    }
}
