<?php

namespace App\Http\Requests\Documents;

use App\DataTransferObjects\Documents\ReplaceDocumentData;
use App\Services\SettingsService;

class ReplaceDocumentRequest extends ManageDocumentsRequest
{
    public function rules(SettingsService $settings): array
    {
        return ['reason' => ['required', 'string', 'max:1000']] + FileRules::rules($settings);
    }

    public function messages(): array
    {
        return FileRules::messages(app(SettingsService::class));
    }

    public function toDto(): ReplaceDocumentData
    {
        return new ReplaceDocumentData($this->route('document'), $this->user(), $this->validated('file'), $this->validated('reason'));
    }
}
