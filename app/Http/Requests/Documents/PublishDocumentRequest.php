<?php

namespace App\Http\Requests\Documents;

use App\DataTransferObjects\Documents\PublishDocumentData;
use App\Enums\Setting;
use App\Services\SettingsService;

class PublishDocumentRequest extends ManageDocumentsRequest
{
    public function rules(SettingsService $settings): array
    {
        return [
            // Left out when the doctor still has active access; the service decides.
            'days' => ['nullable', 'integer', 'min:1', 'max:' . $settings->get(Setting::MaxAccessDays)],
            'can_download' => ['required', 'boolean'],
            'can_share' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['days' => 'number of days'];
    }

    public function toDto(): PublishDocumentData
    {
        $days = $this->validated('days');

        return new PublishDocumentData(
            $this->route('document'),
            $this->user(),
            $days === null ? null : (int) $days,
            $this->boolean('can_download'),
            $this->boolean('can_share'),
        );
    }
}
