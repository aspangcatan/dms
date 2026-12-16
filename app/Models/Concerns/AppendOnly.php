<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Rows can be added but never changed or deleted through the application. */
trait AppendOnly
{
    public static function bootAppendOnly(): void
    {
        foreach (['updating', 'deleting'] as $event) {
            static::$event(function (Model $model) {
                throw new LogicException($model->getTable() . ' is append-only.');
            });
        }
    }

    public function newEloquentBuilder($query)
    {
        return new AppendOnlyBuilder($query);
    }
}
