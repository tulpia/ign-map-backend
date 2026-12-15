<?php

namespace Tests\Feature\Trail;

use App\Enums\Trail\TrailDifficulty;
use App\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrailFilterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<int>
     */
    private function ids(string $query): array
    {
        return collect($this->getJson("/api/trails?{$query}")->assertOk()->json('data'))
            ->pluck('id')->sort()->values()->all();
    }

    public function test_numeric_filters_are_upper_bounds(): void
    {
        $short = Trail::factory()->create(['distance' => 8.5, 'denivele' => 300, 'time_to_complete' => 60]);
        $edge = Trail::factory()->create(['distance' => 10, 'denivele' => 900, 'time_to_complete' => 200]);
        Trail::factory()->create(['distance' => 10.01, 'denivele' => 1500, 'time_to_complete' => 400]);

        $this->assertSame([$short->id, $edge->id], $this->ids('filter[distance]=10'));
        $this->assertSame([$short->id], $this->ids('filter[denivele]=500'));
        $this->assertSame([$short->id, $edge->id], $this->ids('filter[time_to_complete]=200'));
    }

    public function test_difficulty_is_an_exact_match_and_title_a_partial_one(): void
    {
        $hard = Trail::factory()->create(['title' => 'Tour du Semnoz', 'difficulty' => TrailDifficulty::HARD]);
        Trail::factory()->create(['title' => 'Mont Veyrier', 'difficulty' => TrailDifficulty::EASY]);

        $this->assertSame([$hard->id], $this->ids('filter[difficulty]=hard'));
        $this->assertSame([], $this->ids('filter[difficulty]=har'));
        $this->assertSame([$hard->id], $this->ids('filter[title]=semnoz'));
    }

    public function test_sorting_and_unknown_parameters(): void
    {
        $long = Trail::factory()->create(['distance' => 20]);
        $short = Trail::factory()->create(['distance' => 5]);

        $this->assertSame(
            [$long->id, $short->id],
            collect($this->getJson('/api/trails?sort=-distance')->json('data'))->pluck('id')->all()
        );
        $this->getJson('/api/trails?filter[user_id]=1')->assertStatus(400);
        $this->getJson('/api/trails?sort=user_id')->assertStatus(400);
    }
}
