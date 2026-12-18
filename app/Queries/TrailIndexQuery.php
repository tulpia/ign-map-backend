<?php

namespace App\Queries;

use App\Http\Requests\Trail\TrailIndexRequest;
use App\Models\Trail;
use App\QueryBuilder\Filters\BucketsFilter;
use App\QueryBuilder\IncludeAvisWithAuthor;
use App\QueryBuilder\Sorts\KmEffortSort;
use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedInclude;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Filtres et tri de la liste des trails (GET /trails), sur spatie/laravel-query-builder.
 * Un filtre, un tri ou un include inconnu renvoie une 400.
 *
 * Paramètres :
 * - lat_min, lat_max, lng_min, lng_max : bbox sur le point de départ (validée par TrailIndexRequest)
 * - filter[title]                   : recherche partielle
 * - filter[technicity]=1,2          : niveaux de technicité (1 roulant -> 4 très technique)
 * - filter[distance]=lt20,20_30     : tranches de distance (km), cf. DISTANCE_BUCKETS ;
 *                                     "fastpack" y est accepté (OU avec les autres tranches)
 * - filter[denivele]=500_1500       : tranches de D+ (m), cf. DENIVELE_BUCKETS
 * - filter[fastpack]=1              : plans fastpack uniquement
 * - filter[race]=1                  : courses uniquement
 * - filter[race_from], filter[race_to] (Y-m-d) : courses dont l'édition chevauche la période
 * - sort=distance|-distance|title|denivele|time_to_complete|km_effort|race_start_at|created_at
 *   (par défaut : les plus récents)
 * - include=avis                    : avis et leurs auteurs (les images sont toujours chargées)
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

    /**
     * @return QueryBuilder<Trail>
     */
    public static function for(TrailIndexRequest $request): QueryBuilder
    {
        return QueryBuilder::for(Trail::class, $request)
            ->allowedFilters([
                AllowedFilter::partial('title'),
                AllowedFilter::exact('technicity'),
                AllowedFilter::custom('distance', new BucketsFilter(self::DISTANCE_BUCKETS, 'is_fastpack')),
                AllowedFilter::custom('denivele', new BucketsFilter(self::DENIVELE_BUCKETS)),
                AllowedFilter::callback('fastpack', function (Builder $query, mixed $value) {
                    if (self::flag($value)) {
                        $query->where('is_fastpack', true);
                    }
                }),
                AllowedFilter::callback('race', function (Builder $query, mixed $value) {
                    if (self::flag($value)) {
                        $query->where('is_race', true);
                    }
                }),
                // Une édition [start, end ?? start] chevauche [from, to]
                AllowedFilter::callback('race_from', function (Builder $query, mixed $value) {
                    if ($date = self::date($value)) {
                        $query->where('is_race', true)
                            ->whereRaw('COALESCE(race_end_at, race_start_at) >= ?', [$date.' 00:00:00']);
                    }
                }),
                AllowedFilter::callback('race_to', function (Builder $query, mixed $value) {
                    if ($date = self::date($value)) {
                        $query->where('is_race', true)
                            ->where('race_start_at', '<=', $date.' 23:59:59');
                    }
                }),
            ])
            // TrailIndexRequest guarantees all four bounds or none.
            ->when($request->filled('lat_min'), function (Builder $query) use ($request) {
                $query->whereBetween('latitude', [$request->float('lat_min'), $request->float('lat_max')])
                    ->whereBetween('longitude', [$request->float('lng_min'), $request->float('lng_max')]);
            })
            // Images are always loaded (withSummary); `avis` also loads each author.
            ->allowedIncludes(['images', AllowedInclude::custom('avis', new IncludeAvisWithAuthor)])
            ->allowedSorts([
                'title',
                'distance',
                'denivele',
                'time_to_complete',
                'race_start_at',
                'created_at',
                AllowedSort::custom('km_effort', new KmEffortSort),
            ])
            ->defaultSort('-created_at')
            ->withSummary();
    }

    private static function flag(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private static function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
