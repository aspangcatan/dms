<?php

namespace App\Http\Requests\Documents;

use App\DataTransferObjects\Access\ExtendAccessData;
use App\Enums\Setting;
use App\Models\DocumentAccessGrant;
use App\Services\SettingsService;

class ExtendAccessRequest extends DocumentActionRequest
{
    protected function ability(): string
    {
        return 'extendAccess';
    }

    public function rules(SettingsService $settings): array
    {
        return [
            'days' => ['required', 'integer', 'min:1', 'max:' . $settings->get(Setting::MaxAccessDays)],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['days' => 'number of days'];
    }

    public function toDto(DocumentAccessGrant $grant): ExtendAccessData
    {
        return new ExtendAccessData($grant, $this->user(), (int) $this->validated('days'), $this->validated('reason'));
    }
}
