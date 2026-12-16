<?php

namespace App\Http\Requests\Documents;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Staff explain why; the doctor who shared it does not have to. */
class RevokeShareRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('revoke', $this->route('share'));

        return true;
    }

    public function rules(): array
    {
        return ['reason' => [$this->isOwner() ? 'nullable' : 'required', 'string', 'max:1000']];
    }

    public function reason(): string
    {
        return $this->validated('reason') ?? 'Stopped by the doctor who shared it.';
    }

    private function isOwner(): bool
    {
        return $this->route('share')->owner_user_id === $this->user()->id;
    }
}
