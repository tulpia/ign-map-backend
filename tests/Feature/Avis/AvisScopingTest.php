<?php

namespace Tests\Feature\Avis;

use App\Models\Avis;
use App\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AvisScopingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_review_is_only_reachable_through_its_own_trail(): void
    {
        $avis = Avis::factory()->create();
        $otherTrail = Trail::factory()->create();
        Sanctum::actingAs($avis->user);

        $payload = ['note' => 4, 'description' => 'Bien'];

        $this->putJson("/api/trails/{$otherTrail->id}/avis/{$avis->id}", $payload)->assertNotFound();
        $this->deleteJson("/api/trails/{$otherTrail->id}/avis/{$avis->id}")->assertNotFound();

        $this->putJson("/api/trails/{$avis->trail_id}/avis/{$avis->id}", $payload)->assertOk();
        $this->assertSame(4, $avis->fresh()->note);
    }
}
