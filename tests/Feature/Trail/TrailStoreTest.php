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
            'technicity' => 2,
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

    public function test_time_to_complete_is_optional(): void
    {
        $this->postJson('/api/trails', $this->payload(['time_to_complete' => null]))->assertCreated();

        $this->assertNull(Trail::sole()->time_to_complete);
    }

    public function test_it_stores_a_race(): void
    {
        $this->postJson('/api/trails', $this->payload([
            'technicity' => 3,
            'is_race' => '1',
            'race_start_at' => '2027-05-10 07:00:00',
            'race_url' => 'https://example.org/course',
            'race_cutoffs' => [['km' => 20, 'name' => 'Col', 'time' => '2027-05-10 12:00:00']],
            'race_aid_stations' => [['km' => 10, 'name' => 'Refuge', 'type' => 'complet']],
        ]))->assertCreated()
            ->assertJsonPath('is_race', true)
            ->assertJsonPath('race.start_at', '2027-05-10T07:00:00+00:00');

        $trail = Trail::sole();
        $this->assertSame(3, $trail->technicity->value);
        $this->assertSame('Col', $trail->race_cutoffs[0]['name']);
    }

    public function test_a_race_requires_a_start_date(): void
    {
        $this->postJson('/api/trails', $this->payload(['is_race' => '1']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('race_start_at');
    }

    public function test_race_fields_are_cleared_when_the_flag_is_off(): void
    {
        $this->postJson('/api/trails', $this->payload([
            'is_race' => '0',
            'race_url' => 'https://example.org',
        ]))->assertCreated();

        $this->assertNull(Trail::sole()->race_url);
    }

    public function test_a_fastpack_requires_at_least_two_stages(): void
    {
        $this->postJson('/api/trails', $this->payload([
            'is_fastpack' => '1',
            'stages' => [['name' => 'J1', 'end_km' => 30]],
        ]))->assertUnprocessable()->assertJsonValidationErrors('stages');
    }

    public function test_fastpack_stages_are_stored_with_numeric_km(): void
    {
        $this->postJson('/api/trails', $this->payload([
            'is_fastpack' => '1',
            'stages' => [
                ['name' => 'J1', 'end_km' => '30.5', 'sleep_type' => 'refuge_garde'],
                ['name' => 'J2', 'end_km' => '62'],
            ],
        ]))->assertCreated();

        $stages = Trail::sole()->stages;
        $this->assertSame(30.5, $stages[0]['end_km']);
        $this->assertIsNotString($stages[1]['end_km']);
        $this->assertEquals(62, $stages[1]['end_km']);
    }

    public function test_the_technicity_must_be_a_known_level(): void
    {
        $this->postJson('/api/trails', $this->payload(['technicity' => 5]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('technicity');
    }
}
