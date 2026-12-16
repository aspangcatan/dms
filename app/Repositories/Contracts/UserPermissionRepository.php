<?php

namespace App\Repositories\Contracts;

interface UserPermissionRepository
{
    /** @return array<string, string> permission => 'grant' | 'revoke' */
    public function overridesFor(int $userId): array;

    /** @param array<string, string> $overrides replaces every existing exception of this user */
    public function replaceFor(int $userId, array $overrides, int $updatedBy): void;
}
