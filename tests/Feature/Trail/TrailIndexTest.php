<?php

namespace Tests\Feature\Trail;

use App\Enums\Trail\TrailTechnicity;
use App\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrailIndexTest extends TestCase
{
    use RefreshDatabase;

    private function ids(array $params = []): array
    {
        $response = $this->getJson('/trails?'.http_build_query($params));
        $response->assertOk();

        return collect($response->json('data'))->pluck('id')->sort()->values()->all();
    }

    public function test_bbox_filters_on_start_point(): void
    {
        $inside = Trail::factory()->create(['latitude' => 45.5, 'longitude' => 6.5]);
        Trail::factory()->create(['latitude' => 43.0, 'longitude' => 6.5]);

        $this->assertSame([$inside->id], $this->ids([
            'lat_min' => 45, 'lat_max' => 46, 'lng_min' => 6, 'lng_max' => 7,
        ]));
    }

    public function test_bbox_keeps_gps_precision(): void
    {
        $trail = Trail::factory()->create(['latitude' => 45.123456, 'longitude' => 6.654321]);

        $this->assertSame([$trail->id], $this->ids([
            'lat_min' => 45.1234, 'lat_max' => 45.1235, 'lng_min' => 6.6543, 'lng_max' => 6.6544,
        ]));
    }

    public function test_technicity_filter_accepts_several_levels(): void
    {
        $roulant = Trail::factory()->create(['technicity' => TrailTechnicity::ROULANT]);
        $technique = Trail::factory()->create(['technicity' => TrailTechnicity::TECHNIQUE]);
        Trail::factory()->create(['technicity' => TrailTechnicity::TRES_TECHNIQUE]);

        $this->assertSame([$roulant->id, $technique->id], $this->ids(['filter' => ['technicity' => '1,3']]));
    }

    public function test_distance_and_denivele_buckets(): void
    {
        $court = Trail::factory()->create(['distance' => 15, 'denivele' => 400]);
        $marathon = Trail::factory()->create(['distance' => 38, 'denivele' => 1800]);
        $ultra = Trail::factory()->create(['distance' => 80, 'denivele' => 5000]);
        Trail::factory()->create(['distance' => 25, 'denivele' => 900]);

        $this->assertSame([$court->id, $ultra->id], $this->ids(['filter' => ['distance' => 'lt20,gt60']]));
        $this->assertSame([$marathon->id], $this->ids(['filter' => ['distance' => '30_45', 'denivele' => '1500_3000']]));
    }

    public function test_race_filter_and_date_range(): void
    {
        $january = Trail::factory()->race('2027-01-15 07:00:00')->create();
        $multiDay = Trail::factory()->race('2027-02-27 18:00:00', '2027-03-02 12:00:00')->create();
        Trail::factory()->race('2027-06-01 06:00:00')->create();
        Trail::factory()->create();

        $this->assertCount(3, $this->ids(['filter' => ['race' => 1]]));
        $this->assertSame([$january->id], $this->ids(['filter' => ['race_from' => '2027-01-01', 'race_to' => '2027-01-31']]));
        $this->assertSame([$multiDay->id], $this->ids(['filter' => ['race_from' => '2027-03-01', 'race_to' => '2027-03-31']]));
    }

    public function test_fastpack_filter(): void
    {
        $fastpack = Trail::factory()->fastpack()->create();
        Trail::factory()->create();

        $this->assertSame([$fastpack->id], $this->ids(['filter' => ['fastpack' => 1]]));
    }

    public function test_fastpack_distance_bucket_is_combined_with_or(): void
    {
        $fastpack = Trail::factory()->fastpack()->create(['distance' => 90]);
        $marathon = Trail::factory()->create(['distance' => 38]);
        Trail::factory()->create(['distance' => 15]);

        $this->assertSame([$fastpack->id, $marathon->id], $this->ids(['filter' => ['distance' => '30_45,fastpack']]));
    }

    public function test_sort_by_km_effort(): void
    {
        $flat = Trail::factory()->create(['distance' => 30, 'denivele' => 100]);   // 31 km-effort
        $steep = Trail::factory()->create(['distance' => 20, 'denivele' => 2000]); // 40 km-effort

        $ids = collect($this->getJson('/trails?sort=-km_effort')->json('data'))->pluck('id')->all();

        $this->assertSame([$steep->id, $flat->id], $ids);
    }

    public function test_resource_exposes_trail_running_stats(): void
    {
        Trail::factory()->race('2027-01-15 07:00:00')->create([
            'distance' => 30, 'denivele' => 1500, 'technicity' => TrailTechnicity::TECHNIQUE,
        ]);

        $this->getJson('/trails')
            ->assertOk()
            ->assertJsonPath('data.0.stats.technicity', 3)
            ->assertJsonPath('data.0.stats.km_effort', 45)
            ->assertJsonPath('data.0.stats.denivele_per_km', 50)
            ->assertJsonPath('data.0.stats.estimated_time', 45 * Trail::DEFAULT_PACE_MIN_PER_KM_EFFORT)
            ->assertJsonPath('data.0.is_race', true)
            ->assertJsonPath('data.0.race.start_at', '2027-01-15T07:00:00+00:00')
            ->assertJsonPath('data.0.stages', null);
    }
}
