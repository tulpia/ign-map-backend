<?php

namespace Tests\Feature\Trail;

use App\Models\Trail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrailDestroyTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_trail_deletes_its_trace_and_images(): void
    {
        Storage::fake('public');
        $trail = Trail::factory()->create(['trace' => 'traces/t.gpx']);
        $trail->images()->createMany([['path' => 'traces/images/a.jpg'], ['path' => 'traces/images/b.jpg']]);
        foreach (['traces/t.gpx', 'traces/images/a.jpg', 'traces/images/b.jpg'] as $path) {
            Storage::disk('public')->put($path, 'x');
        }
        Storage::disk('public')->put('traces/other.gpx', 'x');

        Sanctum::actingAs($trail->user);
        $this->deleteJson("/api/trails/{$trail->id}")->assertNoContent();

        $this->assertModelMissing($trail);
        $this->assertDatabaseCount('trail_images', 0);
        $this->assertSame(['traces/other.gpx'], Storage::disk('public')->allFiles());
    }

    public function test_only_the_owner_can_delete(): void
    {
        $trail = Trail::factory()->create();

        Sanctum::actingAs(User::factory()->create());
        $this->deleteJson("/api/trails/{$trail->id}")->assertForbidden();

        $this->assertModelExists($trail);
    }
}
