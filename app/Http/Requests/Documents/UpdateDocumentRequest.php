<?php

namespace App\Http\Requests\Documents;

use App\DataTransferObjects\Documents\DocumentDetailsData;
use Illuminate\Validation\Rule;

class UpdateDocumentRequest extends ManageDocumentsRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            // Inactive categories stay valid: the request may have been made before the change.
            'document_category_id' => ['required', 'integer', Rule::exists('document_categories', 'id')],
        ];
    }

    public function attributes(): array
    {
        return ['document_category_id' => 'document category'];
    }

    public function details(): DocumentDetailsData
    {
        return DocumentDetailsData::fromArray($this->validated());
    }
}
