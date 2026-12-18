<?php

namespace Tests\Unit\Services;

use App\Services\GeocodingService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeocodingServiceTest extends TestCase
{
    private const EMPTY = ['type' => 'FeatureCollection', 'features' => []];

    public function test_the_parcel_index_gives_the_town_and_department(): void
    {
        $this->fakeGeocoding('Doussard', '74');

        $location = app(GeocodingService::class)->reverse(45.7835, 6.2195);

        $this->assertSame(['city' => 'Doussard', 'department' => 'Haute-Savoie'], $location);
        Http::assertSent(fn (Request $request) => $request['index'] === 'parcel'
            && $request['lat'] === 45.7835
            && $request['lon'] === 6.2195);
    }

    public function test_it_falls_back_to_the_address_index(): void
    {
        Http::fake(fn (Request $request) => Http::response($request['index'] === 'parcel' ? self::EMPTY : [
            'features' => [['properties' => [
                'city' => 'Annecy',
                'context' => '74, Haute-Savoie, Auvergne-Rhône-Alpes',
            ]]],
        ]));

        $location = app(GeocodingService::class)->reverse(45.8992, 6.1294);

        $this->assertSame(['city' => 'Annecy', 'department' => 'Haute-Savoie'], $location);
        Http::assertSentCount(2);
    }

    public function test_nothing_found_is_null(): void
    {
        Http::fake(['*' => Http::response(self::EMPTY)]);

        $this->assertNull(app(GeocodingService::class)->reverse(45.85, 6.2));
    }

    public function test_an_http_error_is_null_not_an_exception(): void
    {
        Http::fake(['*' => Http::response('Server error', 500)]);

        $this->assertNull(app(GeocodingService::class)->reverse(45.85, 6.2));
    }

    public function test_a_timeout_is_null_not_an_exception(): void
    {
        Http::fake(fn () => throw new ConnectionException('Timed out'));

        $this->assertNull(app(GeocodingService::class)->reverse(45.85, 6.2));
    }
}
