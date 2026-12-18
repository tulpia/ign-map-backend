<?php

namespace Tests\Feature;

use App\Models\Trail;
use Database\Seeders\GelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GelAndGpxTest extends TestCase
{
    use RefreshDatabase;

    public function test_gel_catalogue_is_seeded_and_public(): void
    {
        $this->seed(GelSeeder::class);

        $response = $this->getJson('/api/gels')->assertOk();

        $gels = collect($response->json('data'));
        $this->assertCount(9, $gels);

        $gel160 = $gels->firstWhere('name', 'Gel 160');
        $this->assertSame('Maurten', $gel160['brand']);
        $this->assertEquals(40, $gel160['carbs_g']);
        $this->assertNull($gel160['sodium_mg']);
        $this->assertSame('2026-12-16', $gel160['checked_at']);
    }

    public function test_gpx_download_uses_trail_title(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('traces/abc.gpx', '<gpx/>');
        $trail = Trail::factory()->create(['title' => 'Tour du Semnoz', 'trace' => 'traces/abc.gpx']);

        $response = $this->get("/api/trails/{$trail->id}/gpx")->assertOk();

        $this->assertStringContainsString('tour-du-semnoz.gpx', $response->headers->get('Content-Disposition'));
    }

    public function test_gpx_download_404_when_file_missing(): void
    {
        Storage::fake('public');
        $trail = Trail::factory()->create(['trace' => 'traces/missing.gpx']);

        $this->get("/api/trails/{$trail->id}/gpx")->assertNotFound();
    }
}
