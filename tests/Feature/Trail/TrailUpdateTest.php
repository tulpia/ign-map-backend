<?php

namespace Tests\Feature\Trail;

use App\Models\Trail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrailUpdateTest extends TestCase
{
    use RefreshDatabase;

    private Trail $trail;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->trail = Trail::factory()->create(['trace' => 'traces/old.gpx']);
        $this->trail->images()->create(['path' => 'traces/images/old.jpg']);
        Storage::disk('public')->put('traces/old.gpx', 'old');
        Storage::disk('public')->put('traces/images/old.jpg', 'old');
    }

    /**
     * Send the update the way the SPA does: POST + _method=PUT (multipart).
     *
     * @param  array<string, mixed>  $overrides
     */
    private function update(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->postJson("/api/trails/{$this->trail->id}", array_merge([
            '_method' => 'PUT',
            'description' => 'Nouvelle description',
            'difficulty' => 'hard',
            'time_to_complete' => 90,
        ], $overrides));
    }

    public function test_a_new_trace_and_images_replace_the_old_files(): void
    {
        Sanctum::actingAs($this->trail->user);

        $this->update([
            'trace' => $this->gpxUpload('track'),
            'images' => [UploadedFile::fake()->image('new.jpg')],
        ])->assertOk()->assertJsonPath('stats.latitude', 45.8992381);

        $trail = $this->trail->fresh();
        $disk = Storage::disk('public');

        $disk->assertMissing('traces/old.gpx');
        $disk->assertMissing('traces/images/old.jpg');
        $disk->assertExists($trail->trace);
        $disk->assertExists($trail->images()->sole()->path);
    }

    public function test_an_invalid_trace_keeps_the_old_files_and_stats(): void
    {
        Sanctum::actingAs($this->trail->user);

        $this->update([
            'trace' => $this->gpxUpload('empty'),
            'images' => [UploadedFile::fake()->image('new.jpg')],
        ])->assertUnprocessable()->assertJsonValidationErrors('trace');

        $trail = $this->trail->fresh();
        $this->assertSame('traces/old.gpx', $trail->trace);
        $this->assertSame((string) $this->trail->latitude, (string) $trail->latitude);
        $this->assertSame(
            ['traces/images/old.jpg', 'traces/old.gpx'],
            collect(Storage::disk('public')->allFiles())->sort()->values()->all()
        );
    }

    public function test_only_the_owner_can_update(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->update()->assertForbidden();
    }
}
