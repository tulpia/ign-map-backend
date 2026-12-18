<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /**
     * No test reaches a real API: an unfaked request throws, and services that
     * call out (GeocodingService) treat it as a failure. Fake what you need with
     * Http::fake([...]) or $this->fakeGeocoding().
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * Answer every reverse geocoding call with a cadastral parcel in this town.
     */
    protected function fakeGeocoding(string $city = 'Doussard', string $departmentCode = '74'): void
    {
        Http::fake([
            'data.geopf.fr/geocodage/reverse*' => Http::response([
                'type' => 'FeatureCollection',
                'features' => [['type' => 'Feature', 'properties' => [
                    'city' => $city,
                    'departmentcode' => $departmentCode,
                    '_type' => 'parcel',
                ]]],
            ]),
        ]);
    }

    /**
     * Build an upload from a GPX file in tests/Fixtures/gpx.
     *
     * @param  string  $fixture  File name without extension, e.g. "track"
     */
    protected function gpxUpload(string $fixture): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            "{$fixture}.gpx",
            file_get_contents(__DIR__."/Fixtures/gpx/{$fixture}.gpx")
        );
    }
}
