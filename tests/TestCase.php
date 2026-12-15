<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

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
