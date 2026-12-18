<?php

namespace Tests\Feature\Trail;

use App\Models\Trail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TrailStoreTest extends TestCase
{
    use RefreshDatabase;

    private function gpx(): UploadedFile
    {
        $gpx = <<<'GPX'
<?xml version="1.0" encoding="UTF-8"?>
<gpx version="1.1" creator="test" xmlns="http://www.topografix.com/GPX/1/1">
  <trk><name>t</name><trkseg>
    <trkpt lat="45.900000" lon="6.120000"><ele>500</ele><time>2026-01-01T08:00:00Z</time></trkpt>
    <trkpt lat="45.910000" lon="6.130000"><ele>800</ele><time>2026-01-01T08:30:00Z</time></trkpt>
    <trkpt lat="45.920000" lon="6.140000"><ele>1100</ele><time>2026-01-01T09:00:00Z</time></trkpt>
  </trkseg></trk>
</gpx>
GPX;

        return UploadedFile::fake()->createWithContent('trace.gpx', $gpx);
    }

    public function test_user_can_create_a_race_trail(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/trails', [
            'title' => 'Trail des Glières',
            'description' => 'Course test',
            'trace' => $this->gpx(),
            'technicity' => 3,
            'is_race' => '1',
            'race_start_at' => '2027-05-10 07:00:00',
            'race_url' => 'https://example.org/course',
            'race_cutoffs' => [['km' => 20, 'name' => 'Col', 'time' => '2027-05-10 12:00:00']],
            'race_aid_stations' => [['km' => 10, 'name' => 'Refuge', 'type' => 'complet']],
        ], ['Accept' => 'application/json'])->assertSuccessful();

        $trail = Trail::firstOrFail();
        $this->assertTrue($trail->is_race);
        $this->assertSame(3, $trail->technicity->value);
        $this->assertSame('Col', $trail->race_cutoffs[0]['name']);
        $this->assertNull($trail->time_to_complete);
        $this->assertGreaterThan(0, $trail->denivele);
    }

    public function test_race_requires_a_start_date(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())->post('/trails', [
            'title' => 'Sans date',
            'description' => 'x',
            'trace' => $this->gpx(),
            'technicity' => 2,
            'is_race' => '1',
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('race_start_at');
    }

    public function test_fastpack_requires_at_least_two_stages(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())->post('/trails', [
            'title' => 'Fastpack',
            'description' => 'x',
            'trace' => $this->gpx(),
            'technicity' => 2,
            'is_fastpack' => '1',
            'stages' => [['name' => 'J1', 'end_km' => 30]],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('stages');
    }

    public function test_fastpack_stages_are_stored_with_numeric_km(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())->post('/trails', [
            'title' => 'Fastpack Bauges',
            'description' => 'x',
            'trace' => $this->gpx(),
            'technicity' => 3,
            'is_fastpack' => '1',
            'stages' => [
                ['name' => 'J1', 'end_km' => '30.5', 'sleep_type' => 'refuge_garde'],
                ['name' => 'J2', 'end_km' => '62'],
            ],
        ], ['Accept' => 'application/json'])->assertSuccessful();

        $stages = Trail::firstOrFail()->stages;
        $this->assertSame(30.5, $stages[0]['end_km']);
        $this->assertSame(62, $stages[1]['end_km']);
    }

    public function test_race_fields_are_cleared_when_flag_is_off(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())->post('/trails', [
            'title' => 'Pas une course',
            'description' => 'x',
            'trace' => $this->gpx(),
            'technicity' => 1,
            'is_race' => '0',
            'race_url' => 'https://example.org',
        ], ['Accept' => 'application/json'])->assertSuccessful();

        $this->assertNull(Trail::firstOrFail()->race_url);
    }
}
