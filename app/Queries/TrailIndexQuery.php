<?php

namespace App\Queries;

use App\Enums\Trail\TrailTechnicity;
use App\Models\Trail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Filtres et tri de la liste des trails (GET /trails).
 *
 * Paramètres :
 * - lat_min, lat_max, lng_min, lng_max : bbox sur le point de départ
 * - filter[technicity]=1,2          : niveaux de technicité (1 roulant -> 4 très technique)
 * - filter[distance]=lt20,20_30     : tranches de distance (km), cf. DISTANCE_BUCKETS ;
 *                                     "fastpack" y est accepté (OU avec les autres tranches)
 * - filter[denivele]=500_1500       : tranches de D+ (m), cf. DENIVELE_BUCKETS
 * - filter[fastpack]=1              : plans fastpack uniquement
 * - filter[race]=1                  : courses uniquement
 * - filter[race_from], filter[race_to] (Y-m-d) : courses dont l'édition chevauche la période
 * - sort=distance|-distance|title|denivele|time_to_complete|km_effort|race_start_at
 */
class TrailIndexQuery
{
    /** Tranches de distance en km : [min inclus, max exclu]. */
    public const DISTANCE_BUCKETS = [
        'lt20' => [null, 20],
        '20_30' => [20, 30],
        '30_45' => [30, 45],
        '45_60' => [45, 60],
        'gt60' => [60, null],
    ];

    /** Tranches de D+ en m : [min inclus, max exclu]. */
    public const DENIVELE_BUCKETS = [
        'lt500' => [null, 500],
        '500_1500' => [500, 1500],
        '1500_3000' => [1500, 3000],
        'gt3000' => [3000, null],
    ];

    public const SORTS = ['distance', 'title', 'denivele', 'time_to_complete', 'km_effort', 'race_start_at', 'created_at'];

    public static function apply(Builder $query, Request $request): Builder
    {
        self::applyBbox($query, $request);

        $filters = (array) $request->input('filter', []);

        if ($technicities = self::list($filters['technicity'] ?? null)) {
            $values = array_values(array_filter(
                array_map(fn ($v) => TrailTechnicity::tryFrom((int) $v)?->value, $technicities)
            ));
            if ($values) {
                $query->whereIn('technicity', $values);
            }
        }

        self::applyBuckets($query, 'distance', self::DISTANCE_BUCKETS, $filters['distance'] ?? null, 'is_fastpack');
        self::applyBuckets($query, 'denivele', self::DENIVELE_BUCKETS, $filters['denivele'] ?? null);

        if (self::flag($filters['fastpack'] ?? null)) {
            $query->where('is_fastpack', true);
        }

        if (self::flag($filters['race'] ?? null) || isset($filters['race_from']) || isset($filters['race_to'])) {
            $query->where('is_race', true);

            // Une édition [start, end ?? start] chevauche [from, to]
            if ($from = self::date($filters['race_from'] ?? null)) {
                $query->whereRaw('COALESCE(race_end_at, race_start_at) >= ?', [$from.' 00:00:00']);
            }
            if ($to = self::date($filters['race_to'] ?? null)) {
                $query->where('race_start_at', '<=', $to.' 23:59:59');
            }
        }

        self::applySort($query, $request->input('sort'));

        return $query;
    }

    private static function applyBbox(Builder $query, Request $request): void
    {
        $bbox = $request->only(['lat_min', 'lat_max', 'lng_min', 'lng_max']);

        if (count($bbox) !== 4 || count(array_filter($bbox, 'is_numeric')) !== 4) {
            return;
        }

        $query->whereBetween('latitude', [(float) $bbox['lat_min'], (float) $bbox['lat_max']])
            ->whereBetween('longitude', [(float) $bbox['lng_min'], (float) $bbox['lng_max']]);
    }

    /**
     * Tranches combinées en OU. $flagColumn : colonne booléenne activée par une tranche
     * du même nom que le flag (ex. "fastpack" -> is_fastpack), elle aussi en OU.
     */
    private static function applyBuckets(Builder $query, string $column, array $buckets, mixed $raw, ?string $flagColumn = null): void
    {
        $requested = self::list($raw);
        $keys = array_values(array_intersect($requested, array_keys($buckets)));
        $flagKey = $flagColumn ? substr($flagColumn, 3) : null; // is_fastpack -> fastpack
        $withFlag = $flagKey !== null && in_array($flagKey, $requested, true);

        if (!$keys && !$withFlag) {
            return;
        }

        $query->where(function (Builder $q) use ($column, $buckets, $keys, $withFlag, $flagColumn) {
            if ($withFlag) {
                $q->orWhere($flagColumn, true);
            }

            foreach ($keys as $key) {
                [$min, $max] = $buckets[$key];
                $q->orWhere(function (Builder $range) use ($column, $min, $max) {
                    if ($min !== null) {
                        $range->where($column, '>=', $min);
                    }
                    if ($max !== null) {
                        $range->where($column, '<', $max);
                    }
                });
            }
        });
    }

    private static function applySort(Builder $query, mixed $sort): void
    {
        if (!is_string($sort) || $sort === '') {
            $query->latest();

            return;
        }

        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $field = ltrim($sort, '-');

        if (!in_array($field, self::SORTS, true)) {
            $query->latest();

            return;
        }

        if ($field === 'km_effort') {
            $query->orderByRaw('(distance + denivele / 100.0) '.$direction);

            return;
        }

        $query->orderBy($field, $direction);
    }

    /** "a,b" ou ["a","b"] -> ["a","b"] */
    private static function list(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        $items = is_array($raw) ? $raw : explode(',', (string) $raw);

        return array_values(array_filter(array_map('trim', array_map('strval', $items)), fn ($v) => $v !== ''));
    }

    private static function flag(mixed $raw): bool
    {
        return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
    }

    private static function date(mixed $raw): ?string
    {
        if (!is_string($raw) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return null;
        }

        return $raw;
    }
}
