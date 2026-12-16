<?php

namespace App\Http\Requests\Requests;

use App\DataTransferObjects\Requests\SubmitRequestData;
use App\Enums\Permission;
use App\Services\SettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::RequestsCreate->value);
    }

    public function rules(SettingsService $settings): array
    {
        return PatientRules::RULES + AttachmentRules::rules($settings) + [
            'document_category_id' => ['required', 'integer', Rule::exists('document_categories', 'id')->where('is_active', true)],
            'document_requested' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:2000'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return PatientRules::ATTRIBUTES + ['document_category_id' => 'document category', 'document_requested' => 'document needed'];
    }

    public function messages(): array
    {
        return AttachmentRules::messages(app(SettingsService::class));
    }

    public function toDto(): SubmitRequestData
    {
        return SubmitRequestData::fromArray($this->user(), $this->validated());
    }
}
