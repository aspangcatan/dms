<?php

namespace App\Http\Requests\Requests;

/** Shared by the request form and the correction form. */
final class PatientRules
{
    public const RULES = [
        'patient_hospital_number' => ['required', 'string', 'max:50'],
        'patient_last_name' => ['required', 'string', 'max:100'],
        'patient_first_name' => ['required', 'string', 'max:100'],
        'patient_middle_name' => ['nullable', 'string', 'max:100'],
        'patient_suffix' => ['nullable', 'string', 'max:20'],
        'patient_birthdate' => ['nullable', 'date_format:Y-m-d', 'after:1890-01-01', 'before_or_equal:today'],
    ];

    public const ATTRIBUTES = [
        'patient_hospital_number' => 'hospital number',
        'patient_last_name' => 'last name',
        'patient_first_name' => 'first name',
        'patient_middle_name' => 'middle name',
        'patient_suffix' => 'suffix',
        'patient_birthdate' => 'date of birth',
    ];
}
