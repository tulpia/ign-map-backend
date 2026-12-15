<?php

namespace Tests\Feature\TrailList;

use App\Models\Trail;
use App\Models\TrailList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrailListTrailsTest extends TestCase
{
    use RefreshDatabase;

    private TrailList $list;

    protected function setUp(): void
    {
        parent::setUp();

        $this->list = TrailList::factory()->create();
        Sanctum::actingAs($this->list->user);
    }

    public function test_a_trail_can_be_added_and_removed(): void
    {
        $trail = Trail::factory()->create();

        $this->postJson("/api/lists/{$this->list->id}/trails/{$trail->id}")
            ->assertOk()
            ->assertJsonPath('trails.0.id', $trail->id);
        // Adding twice is a no-op.
        $this->postJson("/api/lists/{$this->list->id}/trails/{$trail->id}")->assertOk();
        $this->assertSame(1, $this->list->trails()->count());

        $this->deleteJson("/api/lists/{$this->list->id}/trails/{$trail->id}")
            ->assertOk()
            ->assertJsonPath('trails', []);
    }

    public function test_update_replaces_the_trails_and_can_rename_only(): void
    {
        [$a, $b] = Trail::factory()->count(2)->create();
        $this->list->trails()->attach($a);

        $this->putJson("/api/lists/{$this->list->id}", ['name' => 'Été', 'trails' => [$b->id]])->assertOk();
        $this->assertEquals([$b->id], $this->list->trails()->pluck('trails.id')->all());

        $this->putJson("/api/lists/{$this->list->id}", ['name' => 'Hiver'])->assertOk();
        $this->assertSame('Hiver', $this->list->fresh()->name);
        $this->assertEquals([$b->id], $this->list->trails()->pluck('trails.id')->all());
    }

    public function test_only_the_owner_can_change_the_list(): void
    {
        $trail = Trail::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/lists/{$this->list->id}/trails/{$trail->id}")->assertForbidden();
        $this->deleteJson("/api/lists/{$this->list->id}/trails/{$trail->id}")->assertForbidden();
    }
}
