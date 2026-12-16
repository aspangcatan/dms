<?php

namespace App\Http\Requests\Documents;

use App\DataTransferObjects\Access\GrantAccessData;
use App\Enums\Setting;
use App\Services\SettingsService;

class GiveAccessRequest extends ManageDocumentsRequest
{
    public function rules(SettingsService $settings): array
    {
        return [
            'days' => ['required', 'integer', 'min:1', 'max:' . $settings->get(Setting::MaxAccessDays)],
            'can_download' => ['required', 'boolean'],
            'can_share' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['days' => 'number of days'];
    }

    public function toDto(): GrantAccessData
    {
        return new GrantAccessData(
            $this->route('document'),
            $this->user(),
            (int) $this->validated('days'),
            $this->boolean('can_download'),
            $this->boolean('can_share'),
        );
    }
}
