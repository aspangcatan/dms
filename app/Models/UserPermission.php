<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A per-user exception to the role's default permissions. */
class UserPermission extends Model
{
    public const GRANT = 'grant';

    public const REVOKE = 'revoke';

    protected $fillable = ['user_id', 'permission', 'type', 'updated_by'];
}
