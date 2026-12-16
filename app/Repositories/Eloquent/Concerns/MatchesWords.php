<?php

namespace App\Repositories\Eloquent\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait MatchesWords
{
    /** Every word must appear in one of the columns. Wildcards typed by the user are plain characters. */
    private function matchEveryWord(Builder $query, string $search, array $columns): void
    {
        foreach (preg_split('/\s+/', trim($search)) as $word) {
            // "!" escapes the wildcards the same way on MySQL and SQLite.
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word) . '%';

            $query->where(function (Builder $match) use ($like, $columns) {
                foreach ($columns as $column) {
                    $match->orWhereRaw("{$column} like ? escape '!'", [$like]);
                }
            });
        }
    }
}
