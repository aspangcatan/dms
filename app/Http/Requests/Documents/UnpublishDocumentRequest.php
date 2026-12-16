<?php

namespace App\Http\Requests\Documents;

class UnpublishDocumentRequest extends ManageDocumentsRequest
{
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:1000']];
    }
}
