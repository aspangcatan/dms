<?php

namespace App\Http\Requests\Documents;

class RestrictDocumentRequest extends DocumentActionRequest
{
    protected function ability(): string
    {
        return 'restrict';
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:1000']];
    }
}
