<?php

namespace Tests\Feature\Trail;

use App\Enums\Trail\TrailTechnicity;
use App\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrailFilterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $params
     * @return list<int>
     */
    private function ids(array $params): array
    {
        return collect($this->getJson('/api/trails?'.http_build_query($params))->assertOk()->json('data'))
            ->pluck('id')->sort()->values()->all();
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

    public function test_bucket_bounds_are_min_inclusive_and_max_exclusive(): void
    {
        $twenty = Trail::factory()->create(['distance' => 20]);
        Trail::factory()->create(['distance' => 19.99]);

        $this->assertSame([$twenty->id], $this->ids(['filter' => ['distance' => '20_30']]));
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

    public function test_title_is_a_partial_match(): void
    {
        $semnoz = Trail::factory()->create(['title' => 'Tour du Semnoz']);
        Trail::factory()->create(['title' => 'Mont Veyrier']);

        $this->assertSame([$semnoz->id], $this->ids(['filter' => ['title' => 'semnoz']]));
    }

    public function test_sort_by_distance_and_by_km_effort(): void
    {
        $flat = Trail::factory()->create(['distance' => 30, 'denivele' => 100]);   // 31 km-effort
        $steep = Trail::factory()->create(['distance' => 20, 'denivele' => 2000]); // 40 km-effort

        $sorted = fn (string $sort) => collect($this->getJson("/api/trails?sort={$sort}")->assertOk()->json('data'))
            ->pluck('id')->all();

        $this->assertSame([$flat->id, $steep->id], $sorted('-distance'));
        $this->assertSame([$steep->id, $flat->id], $sorted('-km_effort'));
    }

    public function test_unknown_filters_and_sorts_are_rejected(): void
    {
        $this->getJson('/api/trails?filter[user_id]=1')->assertStatus(400);
        $this->getJson('/api/trails?filter[difficulty]=hard')->assertStatus(400);
        $this->getJson('/api/trails?sort=user_id')->assertStatus(400);
    }

    public function test_per_page_is_bounded(): void
    {
        Trail::factory()->count(3)->create();

        $this->getJson('/api/trails?per_page=2')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/trails?per_page=500')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }
}
