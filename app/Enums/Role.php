<?php

namespace App\Enums;

/** tdh_user.user_priv.level for syscode "dms". No row means no access to DMS. */
enum Role: string
{
    case Doctor = 'doctor';
    case MedicalRecords = 'medical_records';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Doctor => 'Doctor',
            self::MedicalRecords => 'Medical Records',
            self::Admin => 'Administrator',
        };
    }
}
