<?php

namespace App\Http\Requests\Requests;

use App\DataTransferObjects\Requests\PatientData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CorrectPatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('view', $this->route('documentRequest'));

        return $this->user()->can('correctPatient', $this->route('documentRequest'));
    }

    public function rules(): array
    {
        return PatientRules::RULES;
    }

    public function attributes(): array
    {
        return PatientRules::ATTRIBUTES;
    }

    public function toDto(): PatientData
    {
        return PatientData::fromArray($this->validated());
    }
}
