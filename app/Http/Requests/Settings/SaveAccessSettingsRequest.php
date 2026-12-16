<?php

namespace App\Http\Requests\Settings;

use App\DataTransferObjects\Settings\AccessSettingsData;
use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class SaveAccessSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::SettingsManage->value);
    }

    public function rules(): array
    {
        return [
            'max_access_days' => ['required', 'integer', 'min:1', 'max:365'],
            'duration_choices' => ['required', 'array', 'min:1', 'max:10'],
            'duration_choices.*' => ['bail', 'required', 'integer', 'min:1', 'lte:max_access_days'],
            'allow_custom_duration' => ['required', 'boolean'],
            'allow_extension' => ['required', 'boolean'],
            'count_calendar_days' => ['required', 'boolean'],
            'sharing_enabled' => ['required', 'boolean'],
            'default_can_download' => ['required', 'boolean'],
            'default_can_share' => ['required', 'boolean'],
            'expiry_reminder_days' => ['required', 'integer', 'min:0', 'max:30'],
        ];
    }

    public function attributes(): array
    {
        return ['max_access_days' => 'longest access', 'duration_choices' => 'quick choices', 'expiry_reminder_days' => 'reminder'];
    }

    public function messages(): array
    {
        return [
            'duration_choices.*.integer' => 'Enter the quick choices as whole numbers, separated by commas.',
            'duration_choices.*.min' => 'Each quick choice must be at least 1 day.',
            'duration_choices.*.lte' => 'A quick choice cannot be longer than the longest access.',
        ];
    }

    public function toDto(): AccessSettingsData
    {
        return AccessSettingsData::fromArray($this->validated());
    }
}
