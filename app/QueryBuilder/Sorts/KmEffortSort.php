<?php

namespace App\QueryBuilder\Sorts;

use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\Sorts\Sort;

/**
 * Sort by km-effort (km + D+ / 100), computed in SQL like Trail::getKmEffortAttribute().
 *
 * @implements Sort<\Illuminate\Database\Eloquent\Model>
 */
class KmEffortSort implements Sort
{
    public function __invoke(Builder $query, bool $descending, string $property): void
    {
        $query->orderByRaw('(distance + denivele / 100.0) '.($descending ? 'desc' : 'asc'));
    }
}
