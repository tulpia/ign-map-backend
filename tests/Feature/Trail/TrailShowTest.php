<?php

namespace Tests\Feature\Trail;

use App\Models\Avis;
use App\Models\Trail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrailShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_detail_includes_reviews_with_their_author(): void
    {
        $trail = Trail::factory()->create();
        $avis = Avis::factory()->for($trail)->create(['note' => 3]);

        $this->getJson("/api/trails/{$trail->id}")
            ->assertOk()
            ->assertJsonPath('user_id', $trail->user_id)
            ->assertJsonPath('avis_count', 1)
            ->assertJsonPath('avis_note', 3)
            ->assertJsonPath('avis.0.user.name', $avis->user->name);
    }

    public function test_user_trails_lists_the_current_users_trails(): void
    {
        $user = User::factory()->create();
        $trail = Trail::factory()->for($user)->create();
        Avis::factory()->for($trail)->create();
        Trail::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/user/trails')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $trail->id)
            ->assertJsonPath('0.avis_count', 1);
    }
}
