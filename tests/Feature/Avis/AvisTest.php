<?php

namespace Tests\Feature\Avis;

use App\Models\Avis;
use App\Models\Trail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AvisTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_reviews_a_trail_once(): void
    {
        $trail = Trail::factory()->create();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/trails/{$trail->id}/avis", ['note' => 5, 'description' => null])
            ->assertCreated()
            ->assertJsonPath('note', 5)
            ->assertJsonPath('description', null)
            ->assertJsonPath('user.name', $user->name);

        $this->postJson("/api/trails/{$trail->id}/avis", ['note' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('trail');
        $this->assertSame(1, $trail->avis()->count());
    }

    public function test_the_note_is_between_1_and_5(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $trail = Trail::factory()->create();

        foreach ([0, 6] as $note) {
            $this->postJson("/api/trails/{$trail->id}/avis", ['note' => $note])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('note');
        }
    }

    public function test_only_the_author_can_update_or_delete(): void
    {
        $avis = Avis::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->putJson("/api/trails/{$avis->trail_id}/avis/{$avis->id}", ['note' => 1])
            ->assertForbidden()
            ->assertJsonPath('message', 'This action is unauthorized.');
        $this->deleteJson("/api/trails/{$avis->trail_id}/avis/{$avis->id}")->assertForbidden();

        Sanctum::actingAs($avis->user);
        $this->putJson("/api/trails/{$avis->trail_id}/avis/{$avis->id}", ['note' => 1])
            ->assertOk()
            ->assertJsonPath('note', 1);
        $this->deleteJson("/api/trails/{$avis->trail_id}/avis/{$avis->id}")->assertNoContent();
        $this->assertModelMissing($avis);
    }
}
