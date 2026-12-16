<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use LogicException;

/** Refuses bulk writes that would bypass AppendOnly's model events. */
class AppendOnlyBuilder extends Builder
{
    private const FORWARDED_WRITES = ['truncate', 'updateOrInsert', 'updateFrom'];

    public function update(array $values)
    {
        $this->refuse();
    }

    public function delete()
    {
        $this->refuse();
    }

    public function forceDelete()
    {
        $this->refuse();
    }

    public function upsert(array $values, $uniqueBy, $update = null)
    {
        $this->refuse();
    }

    public function increment($column, $amount = 1, array $extra = [])
    {
        $this->refuse();
    }

    public function decrement($column, $amount = 1, array $extra = [])
    {
        $this->refuse();
    }

    public function incrementEach(array $columns, array $extra = [])
    {
        $this->refuse();
    }

    public function decrementEach(array $columns, array $extra = [])
    {
        $this->refuse();
    }

    public function touch($column = null)
    {
        $this->refuse();
    }

    public function __call($method, $parameters)
    {
        if (in_array($method, self::FORWARDED_WRITES, true)) {
            $this->refuse();
        }

        return parent::__call($method, $parameters);
    }

    private function refuse()
    {
        throw new LogicException($this->getModel()->getTable() . ' is append-only.');
    }
}
