<?php

namespace Tests\Feature\Trail;

use App\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RefreshTrailStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_recomputes_stats_from_the_stored_trace(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('traces/t.gpx', file_get_contents(base_path('tests/Fixtures/gpx/track.gpx')));
        $trail = Trail::factory()->create(['trace' => 'traces/t.gpx', 'latitude' => 45.9, 'longitude' => 6.13, 'distance' => 0]);
        $missing = Trail::factory()->create(['trace' => 'traces/missing.gpx']);

        $this->artisan('trails:refresh-stats')->assertFailed();

        $trail->refresh();
        $this->assertSame(45.8992381, $trail->latitude);
        $this->assertSame(6.1293844, $trail->longitude);
        $this->assertGreaterThan(0, $trail->distance);
        $this->assertSame(55, $trail->denivele);
        $this->assertSame((float) $missing->latitude, $missing->fresh()->latitude);
    }
}
