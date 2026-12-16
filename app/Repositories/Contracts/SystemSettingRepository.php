<?php

namespace App\Repositories\Contracts;

interface SystemSettingRepository
{
    /** The stored value, or null when the setting was never changed. */
    public function find(string $key): mixed;

    public function save(string $key, mixed $value, int $updatedBy): void;
}
