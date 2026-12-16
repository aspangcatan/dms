<?php

namespace App\Http\Requests\Documents;

class RevokeAccessRequest extends DocumentActionRequest
{
    protected function ability(): string
    {
        return 'revokeAccess';
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:1000']];
    }
}
