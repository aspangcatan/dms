<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyTdhModel;
use Illuminate\Database\Eloquent\Model;

/** tdh_user.section: the unit or department a user belongs to. */
class Section extends Model
{
    use ReadOnlyTdhModel;

    protected $table = 'section';

    protected $fillable = ['division', 'description', 'code'];
}
