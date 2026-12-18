<?php

namespace App\Services;

use App\Exceptions\Trail\InvalidGpxException;
use Illuminate\Http\UploadedFile;
use phpGPX\Models\Stats;
use phpGPX\phpGPX;
use Throwable;

/**
 * Service class for handling GPX file operations and statistic extraction.
 */
class GpxService
{
    /**
     * Parse a GPX file and extract core trail statistics.
     *
     * The first track is used; a file with no track falls back to its first route.
     *
     * @param  UploadedFile|string  $file  An upload, or an absolute path to a GPX file
     * @return array{distance: float, elevation_gain: float, latitude: float, longitude: float}
     *
     * @throws InvalidGpxException When the file is unreadable or has no usable points
     */
    public function parse(UploadedFile|string $file): array
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;

        try {
            $gpx = phpGPX::load($path);
        } catch (Throwable $e) {
            throw new InvalidGpxException('GPX file could not be parsed.', previous: $e);
        }

        $stats = $this->firstStats([...$gpx->tracks, ...$gpx->routes]);

        if (! $stats) {
            throw new InvalidGpxException('GPX file has no track or route with points.');
        }

        return [
            'distance' => round($stats->distance / 1000, 2), // metres to km
            'elevation_gain' => (float) $stats->cumulativeElevationGain,
            'latitude' => (float) $stats->startedAtCoords['lat'],
            'longitude' => (float) $stats->startedAtCoords['lng'],
        ];
    }

    /**
     * Return the stats of the first collection (track or route) that has a start point.
     *
     * @param  array<int, \phpGPX\Models\Collection>  $collections
     */
    private function firstStats(array $collections): ?Stats
    {
        foreach ($collections as $collection) {
            $stats = $collection->stats;

            if ($stats && isset($stats->startedAtCoords['lat'], $stats->startedAtCoords['lng'])) {
                return $stats;
            }
        }

        return null;
    }
}
