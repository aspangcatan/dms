<?php

namespace App\DataTransferObjects\Requests;

final class PatientData
{
    public function __construct(
        public readonly string $hospitalNumber,
        public readonly string $lastName,
        public readonly string $firstName,
        public readonly ?string $middleName,
        public readonly ?string $suffix,
        public readonly ?string $birthdate,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            hospitalNumber: $data['patient_hospital_number'],
            lastName: $data['patient_last_name'],
            firstName: $data['patient_first_name'],
            middleName: $data['patient_middle_name'] ?? null,
            suffix: $data['patient_suffix'] ?? null,
            birthdate: $data['patient_birthdate'] ?? null,
        );
    }

    public function toAttributes(): array
    {
        return [
            'patient_hospital_number' => $this->hospitalNumber,
            'patient_last_name' => $this->lastName,
            'patient_first_name' => $this->firstName,
            'patient_middle_name' => $this->middleName,
            'patient_suffix' => $this->suffix,
            'patient_birthdate' => $this->birthdate,
        ];
    }
}
