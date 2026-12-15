<?php

namespace Tests\Feature\Trail;

use App\Models\Trail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrailStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Tour du Semnoz',
            'description' => 'Une boucle.',
            'difficulty' => 'moderate',
            'time_to_complete' => 120,
            'trace' => $this->gpxUpload('track'),
            'images' => [UploadedFile::fake()->image('a.jpg')],
        ], $overrides);
    }

    public function test_it_stores_the_trail_with_stats_from_the_gpx(): void
    {
        $response = $this->postJson('/api/trails', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('stats.latitude', 45.8992381)
            ->assertJsonPath('stats.longitude', 6.1293844);

        $trail = Trail::sole();
        // Full precision survives the database round trip.
        $this->assertSame('45.8992381', (string) $trail->fresh()->latitude);
        $this->assertSame('6.1293844', (string) $trail->fresh()->longitude);
        $this->assertGreaterThan(0, (float) $trail->distance);
        $this->assertLessThan(1, (float) $trail->distance);

        Storage::disk('public')->assertExists($trail->trace);
        Storage::disk('public')->assertExists($trail->images()->sole()->path);
    }

    public function test_a_gpx_without_points_is_a_validation_error_and_leaves_no_files(): void
    {
        $this->postJson('/api/trails', $this->payload(['trace' => $this->gpxUpload('empty')]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('trace');

        $this->assertDatabaseCount('trails', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_guests_cannot_store_a_trail(): void
    {
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/trails', $this->payload())->assertUnauthorized();
    }
}
