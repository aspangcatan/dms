<?php

/*
| Users, sections, job titles and per-system roles live in the hospital's
| shared tdh_user database. DMS reads it live and never writes to it.
*/

return [
    // Connection name in config/database.php that points at tdh_user.
    'connection' => 'user',

    // This system's code in tdh_user.user_priv.syscode.
    'syscode' => 'dms',
];
