<?php

namespace App\Services;

use App\Exceptions\Trail\InvalidGpxException;
use Illuminate\Http\UploadedFile;
use phpGPX\Models\Collection;
use phpGPX\Models\Track;
use phpGPX\phpGPX;
use Throwable;

/**
 * Service class for handling GPX file operations and statistic extraction.
 *
 * Every method reads the same collection: the first track with points, else
 * the first route. Stats and geometry therefore always describe the same line.
 */
class GpxService
{
    /** Start and finish closer than this (metres) make the trail a loop. */
    public const LOOP_TOLERANCE_M = 200;

    /** Minimum spacing (metres) between two points of the simplified line. */
    public const GEOJSON_MIN_SPACING_M = 10;

    /** Maximum number of points of the simplified line. */
    public const GEOJSON_MAX_POINTS = 2000;

    /**
     * Parse a GPX file and extract core trail statistics.
     *
     * @param  UploadedFile|string  $file  An upload, or an absolute path to a GPX file
     * @return array{distance: float, elevation_gain: float, elevation_loss: float, altitude_min: ?float, altitude_max: ?float, is_loop: bool, latitude: float, longitude: float}
     *
     * @throws InvalidGpxException When the file is unreadable or has no usable points
     */
    public function parse(UploadedFile|string $file): array
    {
        $stats = $this->firstCollection($file)->stats;

        return [
            'distance' => round($stats->distance / 1000, 2), // metres to km
            'elevation_gain' => (float) $stats->cumulativeElevationGain,
            'elevation_loss' => (float) $stats->cumulativeElevationLoss,
            'altitude_min' => $stats->minAltitude === null ? null : (float) $stats->minAltitude,
            'altitude_max' => $stats->maxAltitude === null ? null : (float) $stats->maxAltitude,
            'is_loop' => $this->isLoop($stats->startedAtCoords, $stats->finishedAtCoords),
            'latitude' => (float) $stats->startedAtCoords['lat'],
            'longitude' => (float) $stats->startedAtCoords['lng'],
        ];
    }

    /**
     * Build a simplified GeoJSON LineString of the trace, for the trail page.
     *
     * Coordinates are [lng, lat, altitude]; `properties.distances` holds the
     * cumulative distance (km) of each point. Points closer than
     * GEOJSON_MIN_SPACING_M to the previous kept one are dropped, then the line
     * is thinned evenly down to GEOJSON_MAX_POINTS. First and last points are kept.
     *
     * @param  UploadedFile|string  $file  An upload, or an absolute path to a GPX file
     * @return array{type: string, geometry: array{type: string, coordinates: list<array{0: float, 1: float, 2: ?float}>}, properties: array{distances: list<float>}}
     *
     * @throws InvalidGpxException When the file is unreadable or has no usable points
     */
    public function geojson(UploadedFile|string $file): array
    {
        $points = $this->measure($this->firstCollection($file));

        $kept = $this->dropClosePoints($points);
        $kept = $this->thin($kept, self::GEOJSON_MAX_POINTS);

        return [
            'type' => 'Feature',
            'geometry' => [
                'type' => 'LineString',
                'coordinates' => array_map(fn (array $p) => [$p['lng'], $p['lat'], $p['ele']], $kept),
            ],
            'properties' => [
                'distances' => array_map(fn (array $p) => round($p['m'] / 1000, 3), $kept),
            ],
        ];
    }

    /**
     * Load the file and return its first track (or route) that has a start point.
     *
     * @throws InvalidGpxException
     */
    private function firstCollection(UploadedFile|string $file): Collection
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;

        try {
            $gpx = phpGPX::load($path);
        } catch (Throwable $e) {
            throw new InvalidGpxException('GPX file could not be parsed.', previous: $e);
        }

        foreach ([...$gpx->tracks, ...$gpx->routes] as $collection) {
            $stats = $collection->stats;

            if ($stats && isset($stats->startedAtCoords['lat'], $stats->startedAtCoords['lng'])) {
                return $collection;
            }
        }

        throw new InvalidGpxException('GPX file has no track or route with points.');
    }

    /**
     * @param  array{lat: float, lng: float}|null  $start
     * @param  array{lat: float, lng: float}|null  $finish
     */
    private function isLoop(?array $start, ?array $finish): bool
    {
        if (! isset($start['lat'], $start['lng'], $finish['lat'], $finish['lng'])) {
            return false;
        }

        return $this->haversine($start['lat'], $start['lng'], $finish['lat'], $finish['lng']) <= self::LOOP_TOLERANCE_M;
    }

    /**
     * Flatten the points with their cumulative distance along the line.
     *
     * Computed here rather than read from phpGPX, whose point distances restart
     * at every track segment. Like phpGPX's total, the jump between two segments
     * (a pause in the recording) is not counted, so the last distance matches
     * the trail's `distance`.
     *
     * @return list<array{lng: float, lat: float, ele: ?float, m: float}>
     */
    private function measure(Collection $collection): array
    {
        $segments = $collection instanceof Track
            ? array_map(fn ($segment) => $segment->points, $collection->segments)
            : [$collection->points];

        $measured = [];
        $total = 0.0;

        foreach ($segments as $points) {
            $previous = null;

            foreach ($points as $point) {
                $lat = (float) $point->latitude;
                $lng = (float) $point->longitude;

                if ($previous) {
                    $total += $this->haversine($previous['lat'], $previous['lng'], $lat, $lng);
                }

                $previous = [
                    'lng' => $lng,
                    'lat' => $lat,
                    'ele' => $point->elevation === null ? null : round((float) $point->elevation, 1),
                    'm' => $total,
                ];
                $measured[] = $previous;
            }
        }

        return $measured;
    }

    /**
     * Keep a point only when it is far enough (along the line) from the last kept one.
     *
     * @param  list<array{lng: float, lat: float, ele: ?float, m: float}>  $points
     * @return list<array{lng: float, lat: float, ele: ?float, m: float}>
     */
    private function dropClosePoints(array $points): array
    {
        if (count($points) <= 2) {
            return $points;
        }

        $last = array_pop($points);
        $kept = [array_shift($points)];

        foreach ($points as $point) {
            if ($point['m'] - end($kept)['m'] >= self::GEOJSON_MIN_SPACING_M) {
                $kept[] = $point;
            }
        }

        $kept[] = $last;

        return $kept;
    }

    /**
     * Keep at most $max points, evenly spread, first and last included.
     *
     * @template T
     *
     * @param  list<T>  $points
     * @return list<T>
     */
    private function thin(array $points, int $max): array
    {
        $count = count($points);

        if ($count <= $max) {
            return $points;
        }

        $step = ($count - 1) / ($max - 1);

        return array_map(fn (int $i) => $points[(int) round($i * $step)], range(0, $max - 1));
    }

    /**
     * Great-circle distance in metres.
     */
    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371000 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
