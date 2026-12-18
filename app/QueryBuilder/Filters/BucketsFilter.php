<?php

namespace App\QueryBuilder\Filters;

use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\Filters\Filter;

/**
 * Range buckets combined with OR, e.g. filter[distance]=lt20,30_45.
 *
 * Each bucket is [min inclusive, max exclusive], null meaning unbounded. An
 * optional boolean column is matched by the bucket named after it, also with
 * OR (is_fastpack is matched by "fastpack"). Unknown buckets are ignored.
 *
 * @implements Filter<\Illuminate\Database\Eloquent\Model>
 */
class BucketsFilter implements Filter
{
    /**
     * @param  array<string, array{0: int|float|null, 1: int|float|null}>  $buckets
     */
    public function __construct(
        private array $buckets,
        private ?string $flagColumn = null,
    ) {}

    public function __invoke(Builder $query, mixed $value, string $property): void
    {
        $requested = array_map('strval', (array) $value);
        $keys = array_values(array_intersect($requested, array_keys($this->buckets)));
        $withFlag = $this->flagColumn !== null
            && in_array(substr($this->flagColumn, 3), $requested, true); // is_fastpack -> fastpack

        if (! $keys && ! $withFlag) {
            return;
        }

        $query->where(function (Builder $q) use ($property, $keys, $withFlag) {
            if ($withFlag) {
                $q->orWhere($this->flagColumn, true);
            }

            foreach ($keys as $key) {
                [$min, $max] = $this->buckets[$key];

                $q->orWhere(function (Builder $range) use ($property, $min, $max) {
                    if ($min !== null) {
                        $range->where($property, '>=', $min);
                    }
                    if ($max !== null) {
                        $range->where($property, '<', $max);
                    }
                });
            }
        });
    }
}
