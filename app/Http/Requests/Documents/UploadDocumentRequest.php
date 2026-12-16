<?php

namespace App\Http\Requests\Documents;

use App\DataTransferObjects\Documents\UploadDocumentData;
use App\Services\SettingsService;

class UploadDocumentRequest extends UpdateDocumentRequest
{
    public function rules(): array
    {
        return parent::rules() + FileRules::rules(app(SettingsService::class));
    }

    public function messages(): array
    {
        return FileRules::messages(app(SettingsService::class));
    }

    public function toDto(): UploadDocumentData
    {
        return new UploadDocumentData($this->route('documentRequest'), $this->user(), $this->details(), $this->validated('file'));
    }
}
