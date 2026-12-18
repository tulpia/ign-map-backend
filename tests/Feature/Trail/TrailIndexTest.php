<?php

namespace Tests\Feature\Trail;

use App\Enums\Trail\TrailTechnicity;
use App\Models\Avis;
use App\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TrailIndexTest extends TestCase
{
    use RefreshDatabase;

    private const BBOX = ['lat_min' => 45.8, 'lat_max' => 46.0, 'lng_min' => 6.0, 'lng_max' => 6.3];

    public function test_only_trails_starting_inside_the_bbox_are_listed(): void
    {
        $inside = Trail::factory()->at(45.8992381, 6.1293844)->create();
        Trail::factory()->at(45.7654321, 6.1293844)->create(); // south of the box
        Trail::factory()->at(45.9, 6.3000001)->create(); // just east of the box

        $this->getJson('/api/trails?'.http_build_query(self::BBOX))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $inside->id)
            ->assertJsonPath('data.0.stats.latitude', 45.8992381);
    }

    public function test_the_bbox_is_all_or_nothing_and_must_be_ordered(): void
    {
        $this->getJson('/api/trails?lat_min=45.8&lat_max=46')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lng_min', 'lng_max']);

        $this->getJson('/api/trails?'.http_build_query(['lat_min' => 46.0, 'lat_max' => 45.8] + self::BBOX))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lat_min');

        $this->getJson('/api/trails?'.http_build_query(['lng_max' => 'east'] + self::BBOX))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lng_max');

        $this->getJson('/api/trails')->assertOk();
    }

    public function test_reviews_are_summarised_and_only_listed_on_request(): void
    {
        $trail = Trail::factory()->create();
        Avis::factory()->for($trail)->createMany([['note' => 4], ['note' => 5]]);

        $this->getJson('/api/trails')
            ->assertOk()
            ->assertJsonPath('data.0.avis_count', 2)
            ->assertJsonPath('data.0.avis_note', 4.5)
            ->assertJsonMissingPath('data.0.avis');

        $this->getJson('/api/trails?include=avis')
            ->assertOk()
            ->assertJsonCount(2, 'data.0.avis')
            ->assertJsonStructure(['data' => [['avis' => [['id', 'note', 'description', 'user' => ['id', 'name'], 'created_at']]]]]);
    }

    public function test_the_number_of_queries_does_not_grow_with_the_number_of_trails(): void
    {
        $seed = function (int $count): void {
            Trail::factory()->count($count)->create()->each(function (Trail $trail) {
                $trail->images()->create(['path' => 'traces/images/x.jpg']);
                Avis::factory()->count(2)->for($trail)->create();
            });
        };
        $countQueries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/trails?include=avis')->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $seed(2);
        $few = $countQueries();
        $seed(8);

        $this->assertSame($few, $countQueries());
    }

    public function test_resource_exposes_trail_running_stats(): void
    {
        Trail::factory()->race('2027-01-15 07:00:00')->create([
            'distance' => 30, 'denivele' => 1500, 'technicity' => TrailTechnicity::TECHNIQUE,
        ]);

        $this->getJson('/api/trails')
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
