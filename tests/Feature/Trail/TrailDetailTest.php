<?php

namespace Tests\Feature\Trail;

use App\Models\Avis;
use App\Models\Trail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Data of the trail page: location, GPX stats, GeoJSON and review distribution.
 */
class TrailDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function storeTrail(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        Sanctum::actingAs(User::factory()->create());

        return $this->postJson('/api/trails', array_merge([
            'title' => 'Tour du Semnoz',
            'description' => 'Une boucle.',
            'technicity' => 2,
            'trace' => $this->gpxUpload('loop'),
        ], $overrides));
    }

    /**
     * A trail whose stored trace is one of the GPX fixtures.
     */
    private function trailWithTrace(string $fixture = 'loop'): Trail
    {
        Storage::disk('public')->put("traces/{$fixture}.gpx", file_get_contents(base_path("tests/Fixtures/gpx/{$fixture}.gpx")));

        return Trail::factory()->create(['trace' => "traces/{$fixture}.gpx"]);
    }

    public function test_store_saves_the_gpx_stats_and_the_start_town(): void
    {
        $this->fakeGeocoding('Annecy', '74');

        $this->storeTrail()
            ->assertCreated()
            ->assertJsonPath('location', ['city' => 'Annecy', 'department' => 'Haute-Savoie'])
            ->assertJsonPath('stats.is_loop', true)
            ->assertJsonPath('stats.denivele', 70) // the climb between the two segments is not counted
            ->assertJsonPath('stats.denivele_negatif', 108)
            ->assertJsonPath('stats.altitude_min', 450)
            ->assertJsonPath('stats.altitude_max', 560);

        $trail = Trail::sole();
        $this->assertSame('Annecy', $trail->city);
        Http::assertSent(fn ($request) => $request['lat'] === 45.8992381 && $request['lon'] === 6.1293844);
    }

    public function test_a_failed_geocoding_does_not_block_the_store(): void
    {
        Http::fake(['*' => Http::response('Down', 503)]);

        $this->storeTrail()
            ->assertCreated()
            ->assertJsonPath('location', ['city' => null, 'department' => null]);

        $this->assertDatabaseCount('trails', 1);
    }

    public function test_update_geocodes_again_only_when_the_trace_changes(): void
    {
        $this->fakeGeocoding('Doussard');
        $trail = Trail::factory()->create(['city' => 'Annecy', 'department' => 'Haute-Savoie']);
        Sanctum::actingAs($trail->user);

        $this->postJson("/api/trails/{$trail->id}", ['_method' => 'PUT', 'description' => 'Autre', 'technicity' => 3])
            ->assertOk()
            ->assertJsonPath('location.city', 'Annecy');
        Http::assertNothingSent();

        $this->postJson("/api/trails/{$trail->id}", ['_method' => 'PUT', 'description' => 'Autre', 'technicity' => 3, 'trace' => $this->gpxUpload('track')])
            ->assertOk()
            ->assertJsonPath('location.city', 'Doussard')
            ->assertJsonPath('stats.is_loop', false);
    }

    public function test_geojson_returns_the_simplified_trace(): void
    {
        $trail = $this->trailWithTrace();

        $this->getJson("/api/trails/{$trail->id}/geojson")
            ->assertOk()
            ->assertJsonPath('type', 'Feature')
            ->assertJsonPath('geometry.type', 'LineString')
            ->assertJsonPath('geometry.coordinates.0', [6.1293844, 45.8992381, 450])
            ->assertJsonPath('properties.distances.0', 0);
    }

    public function test_geojson_is_cached_until_the_trail_changes(): void
    {
        $trail = $this->trailWithTrace();
        $this->getJson("/api/trails/{$trail->id}/geojson")->assertOk();

        // Same version: served from the cache, even if the file changed on disk.
        Storage::disk('public')->put($trail->trace, file_get_contents(base_path('tests/Fixtures/gpx/route.gpx')));
        $this->getJson("/api/trails/{$trail->id}/geojson")->assertJsonPath('geometry.coordinates.0.1', 45.8992381);

        $this->travel(1)->minute();
        $trail->touch();
        $this->getJson("/api/trails/{$trail->id}/geojson")->assertJsonPath('geometry.coordinates.0.1', 45.7654321);
    }

    public function test_geojson_is_a_404_without_a_readable_trace(): void
    {
        $missing = Trail::factory()->create(['trace' => 'traces/missing.gpx']);
        $this->getJson("/api/trails/{$missing->id}/geojson")->assertNotFound();

        $broken = $this->trailWithTrace('broken');
        $this->getJson("/api/trails/{$broken->id}/geojson")->assertNotFound();
    }

    public function test_the_detail_gives_the_review_distribution(): void
    {
        $trail = Trail::factory()->create();
        Avis::factory()->for($trail)->count(2)->create(['note' => 5]);
        Avis::factory()->for($trail)->create(['note' => 2]);

        $this->getJson("/api/trails/{$trail->id}")
            ->assertOk()
            ->assertJsonPath('avis_distribution', ['5' => 2, '4' => 0, '3' => 0, '2' => 1, '1' => 0]);

        // Not on the index without the reviews.
        $this->getJson('/api/trails')->assertJsonMissingPath('data.0.avis_distribution');
    }

    public function test_the_geocode_command_fills_trails_without_a_town(): void
    {
        $this->fakeGeocoding('Talloires-Montmin');
        $todo = Trail::factory()->create();
        $done = Trail::factory()->create(['city' => 'Annecy', 'department' => 'Haute-Savoie']);

        $this->artisan('trails:geocode')->assertSuccessful();

        $this->assertSame('Talloires-Montmin', $todo->fresh()->city);
        $this->assertSame('Haute-Savoie', $todo->fresh()->department);
        $this->assertSame('Annecy', $done->fresh()->city);
        Http::assertSentCount(1);

        $this->artisan('trails:geocode --all')->assertSuccessful();
        $this->assertSame('Talloires-Montmin', $done->fresh()->city);
    }

    public function test_the_geocode_command_fails_when_a_trail_is_not_found(): void
    {
        Http::fake(['*' => Http::response(['features' => []])]);
        Trail::factory()->create();

        $this->artisan('trails:geocode')->assertFailed();
    }

    public function test_refresh_stats_fills_the_new_gpx_columns(): void
    {
        $trail = $this->trailWithTrace();

        $this->artisan('trails:refresh-stats')->assertSuccessful();

        $trail->refresh();
        $this->assertTrue($trail->is_loop);
        $this->assertSame(108, $trail->denivele_negatif);
        $this->assertSame(560, $trail->altitude_max);
    }
}
