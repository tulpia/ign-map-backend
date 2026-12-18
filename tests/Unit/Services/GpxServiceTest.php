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
