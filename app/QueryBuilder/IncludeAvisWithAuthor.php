<?php

namespace App\QueryBuilder;

use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\Includes\IncludeInterface;

/**
 * `?include=avis`: loads the reviews together with their author, which
 * TrailResource always prints. A plain relationship include would leave
 * `avis.user` to be lazy-loaded once per review.
 */
class IncludeAvisWithAuthor implements IncludeInterface
{
    public function __invoke(Builder $query, string $include): void
    {
        $query->with('avis.user:id,name');
    }
}
