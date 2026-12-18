<?php

namespace Tests\Feature\TrailList;

use App\Models\TrailList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrailListTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_are_created_and_returned_as_resources(): void
    {
        $user = User::factory()->create();
        TrailList::factory()->create(); // someone else's
        Sanctum::actingAs($user);

        $this->postJson('/api/lists', ['name' => 'Été'])
            ->assertCreated()
            ->assertJson(['name' => 'Été', 'trails' => []]);

        $this->getJson('/api/lists')->assertOk()->assertJsonCount(1)->assertJsonPath('0.name', 'Été');
    }

    public function test_other_users_lists_are_private(): void
    {
        $list = TrailList::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/lists/{$list->id}")->assertForbidden();
        $this->putJson("/api/lists/{$list->id}", ['name' => 'Pirate'])->assertForbidden();
        $this->deleteJson("/api/lists/{$list->id}")->assertForbidden();

        Sanctum::actingAs($list->user);
        $this->getJson("/api/lists/{$list->id}")->assertOk()->assertJsonPath('id', $list->id);
        $this->deleteJson("/api/lists/{$list->id}")->assertNoContent();
    }

    public function test_guests_get_a_json_401(): void
    {
        $this->getJson('/api/lists')->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
        $this->getJson('/api/user')->assertUnauthorized();
    }
}
