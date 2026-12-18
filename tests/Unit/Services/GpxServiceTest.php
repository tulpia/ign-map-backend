<?php

namespace Tests\Unit\Services;

use App\Exceptions\Trail\InvalidGpxException;
use App\Services\GpxService;
use Tests\TestCase;

class GpxServiceTest extends TestCase
{
    public function test_it_reads_stats_from_the_first_track(): void
    {
        $stats = (new GpxService)->parse($this->gpxUpload('track'));

        $this->assertSame(45.8992381, $stats['latitude']);
        $this->assertSame(6.1293844, $stats['longitude']);
        $this->assertEqualsWithDelta(0.45, $stats['distance'], 0.1);
        $this->assertSame(55.0, $stats['elevation_gain']);
        $this->assertSame(5.0, $stats['elevation_loss']);
        $this->assertSame(450.0, $stats['altitude_min']);
        $this->assertSame(500.0, $stats['altitude_max']);
        $this->assertFalse($stats['is_loop']);
    }

    public function test_a_trace_ending_near_its_start_is_a_loop(): void
    {
        $stats = (new GpxService)->parse($this->gpxUpload('loop'));

        $this->assertTrue($stats['is_loop']);
        $this->assertSame(560.0, $stats['altitude_max']);
    }

    public function test_geojson_is_a_line_string_with_cumulative_distances(): void
    {
        $geojson = (new GpxService)->geojson($this->gpxUpload('loop'));

        $this->assertSame('Feature', $geojson['type']);
        $this->assertSame('LineString', $geojson['geometry']['type']);
        $this->assertSame([6.1293844, 45.8992381, 450.0], $geojson['geometry']['coordinates'][0]);

        $distances = $geojson['properties']['distances'];
        $this->assertCount(count($geojson['geometry']['coordinates']), $distances);
        $this->assertSame(0.0, $distances[0]);
        // Cumulative across track segments: never reset.
        $sorted = $distances;
        sort($sorted);
        $this->assertSame($sorted, $distances);
        $this->assertEqualsWithDelta(
            (new GpxService)->parse($this->gpxUpload('loop'))['distance'],
            end($distances),
            0.01
        );
    }

    public function test_geojson_drops_close_points_and_caps_their_number(): void
    {
        // 5 000 points about 2 m apart, then every other point 30 m further.
        $points = '';
        for ($i = 0; $i < 5000; $i++) {
            $points .= sprintf('<trkpt lat="%.7f" lon="6.1"><ele>500</ele></trkpt>', 45.9 + $i * 0.00002);
        }
        $path = tempnam(sys_get_temp_dir(), 'gpx');
        file_put_contents($path, '<?xml version="1.0"?><gpx version="1.1" xmlns="http://www.topografix.com/GPX/1/1"><trk><trkseg>'.$points.'</trkseg></trk></gpx>');

        $geojson = (new GpxService)->geojson($path);
        unlink($path);

        $coordinates = $geojson['geometry']['coordinates'];
        $this->assertLessThanOrEqual(GpxService::GEOJSON_MAX_POINTS, count($coordinates));
        $this->assertSame(45.9, $coordinates[0][1]);
        $this->assertSame(45.99998, $coordinates[array_key_last($coordinates)][1]);

        $distances = $geojson['properties']['distances'];
        for ($i = 1; $i < count($distances) - 1; $i++) {
            $this->assertGreaterThanOrEqual(GpxService::GEOJSON_MIN_SPACING_M / 1000 - 0.001, $distances[$i] - $distances[$i - 1]);
        }
    }

    public function test_geojson_rejects_a_file_without_points(): void
    {
        $this->expectException(InvalidGpxException::class);

        (new GpxService)->geojson($this->gpxUpload('empty'));
    }

    public function test_it_falls_back_to_the_first_route(): void
    {
        $stats = (new GpxService)->parse($this->gpxUpload('route'));

        $this->assertSame(45.7654321, $stats['latitude']);
        $this->assertSame(6.2345678, $stats['longitude']);
    }

    public function test_it_accepts_a_path(): void
    {
        $stats = (new GpxService)->parse(base_path('tests/Fixtures/gpx/track.gpx'));

        $this->assertSame(45.8992381, $stats['latitude']);
    }

    public function test_a_file_without_track_or_route_is_rejected(): void
    {
        $this->expectException(InvalidGpxException::class);

        (new GpxService)->parse($this->gpxUpload('empty'));
    }

    public function test_a_malformed_file_is_rejected(): void
    {
        $this->expectException(InvalidGpxException::class);

        (new GpxService)->parse($this->gpxUpload('broken'));
    }
}
