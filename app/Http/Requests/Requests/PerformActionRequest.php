<?php

namespace App\Http\Requests\Requests;

use App\DataTransferObjects\Requests\RequestActionData;
use App\Enums\RequestAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PerformActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('view', $this->route('documentRequest'));
        $action = $this->action();

        // An unknown action is refused by the rules below.
        return $action === null || $this->user()->can('act', [$this->route('documentRequest'), $action]);
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::enum(RequestAction::class)],
            'reason' => [Rule::requiredIf(fn () => (bool) $this->action()?->needsReason()), 'nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return ['reason.required' => 'Please fill this in.'];
    }

    public function toDto(): RequestActionData
    {
        return new RequestActionData($this->route('documentRequest'), $this->user(), $this->action(), $this->validated('reason'));
    }

    private function action(): ?RequestAction
    {
        $action = $this->input('action');

        return is_string($action) ? RequestAction::tryFrom($action) : null;
    }
}
