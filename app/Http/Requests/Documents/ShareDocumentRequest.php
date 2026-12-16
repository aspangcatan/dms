<?php

namespace App\Http\Requests\Documents;

use App\DataTransferObjects\Access\ShareDocumentData;
use App\Enums\Setting;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ShareDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('share', $this->route('document'));

        return true;
    }

    public function rules(SettingsService $settings): array
    {
        return [
            'recipient_id' => ['required', 'integer'],
            'days' => ['required', 'integer', 'min:1', 'max:' . $settings->get(Setting::MaxAccessDays)],
            'can_download' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['days' => 'number of days'];
    }

    public function messages(): array
    {
        return ['recipient_id.required' => 'Choose a doctor from the list.'];
    }

    /** The owner is always the person signed in. */
    public function toDto(User $recipient): ShareDocumentData
    {
        return new ShareDocumentData($this->route('document'), $this->user(), $recipient, (int) $this->validated('days'), $this->boolean('can_download'));
    }
}
