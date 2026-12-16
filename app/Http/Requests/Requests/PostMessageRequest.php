<?php

namespace App\Http\Requests\Requests;

use App\DataTransferObjects\Requests\PostMessageData;
use App\Services\SettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class PostMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('converse', $this->route('documentRequest'));

        return true;
    }

    public function rules(SettingsService $settings): array
    {
        return ['message' => ['required_without:attachments', 'nullable', 'string', 'max:5000']] + AttachmentRules::rules($settings);
    }

    public function messages(): array
    {
        return ['message.required_without' => 'Write a message or attach a file.'] + AttachmentRules::messages(app(SettingsService::class));
    }

    public function toDto(): PostMessageData
    {
        return new PostMessageData(
            $this->route('documentRequest'),
            $this->user(),
            $this->validated('message'),
            array_values($this->validated('attachments') ?? []),
        );
    }
}
