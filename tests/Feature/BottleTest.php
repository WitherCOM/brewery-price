<?php

namespace Tests\Feature;

use App\Enum\Bottle\Icon;
use App\Models\Batch;
use App\Models\BatchBottle;
use App\Models\Bottle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('bottles'))->assertRedirect(route('login'));
    }

    public function test_index_lists_bottles_ordered_by_name(): void
    {
        Bottle::factory()->create(['name' => 'Zeta', 'volume' => 5]);
        Bottle::factory()->create(['name' => 'Alpha', 'volume' => 0.5]);

        $this->actingAs(User::factory()->create())
            ->get(route('bottles'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Bottle/Index')
                ->has('bottles', 2)
                ->where('bottles.0.name', 'Alpha')
                ->where('bottles.0.volume', 0.5)
                ->has('icons', 3)
                ->has('bottles.0.icon')
                ->where('bottles.1.name', 'Zeta'));
    }

    public function test_bottle_can_be_created(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('bottles.store'), ['name' => 'Corny keg', 'volume' => 19, 'icon' => 'keg'])
            ->assertRedirect(route('bottles'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bottles', ['name' => 'Corny keg', 'volume' => 19, 'icon' => 'keg']);
    }

    public function test_creating_validates_input(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('bottles.store'), ['name' => '', 'volume' => 0, 'icon' => 'nope'])
            ->assertSessionHasErrors(['name', 'volume', 'icon']);

        $this->assertDatabaseCount('bottles', 0);
    }

    public function test_icon_is_required(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('bottles.store'), ['name' => 'Keg', 'volume' => 5])
            ->assertSessionHasErrors('icon');
    }

    public function test_bottle_can_be_updated(): void
    {
        $bottle = Bottle::factory()->create(['name' => 'Old', 'volume' => 1]);

        $this->actingAs(User::factory()->create())
            ->patch(route('bottles.update', $bottle), ['name' => 'New', 'volume' => 0.33, 'icon' => 'can'])
            ->assertRedirect(route('bottles'))
            ->assertSessionHas('success');

        $bottle->refresh();
        $this->assertSame('New', $bottle->name);
        $this->assertSame(0.33, $bottle->volume);
        $this->assertSame(Icon::Can, $bottle->icon);
    }

    public function test_updating_validates_input(): void
    {
        $bottle = Bottle::factory()->create(['name' => 'Keep', 'volume' => 1]);

        $this->actingAs(User::factory()->create())
            ->patch(route('bottles.update', $bottle), ['name' => 'X', 'volume' => -1, 'icon' => 'can'])
            ->assertSessionHasErrors('volume');

        $this->assertSame('Keep', $bottle->fresh()->name);
    }

    public function test_bottle_can_be_deleted(): void
    {
        $bottle = Bottle::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('bottles.destroy', $bottle))
            ->assertRedirect(route('bottles'))
            ->assertSessionHas('success');

        $this->assertModelMissing($bottle);
    }

    public function test_bottle_used_by_a_batch_cannot_be_deleted(): void
    {
        $bottle = Bottle::factory()->create();
        $batch = Batch::create(['name' => 'B', 'recipe' => [], 'expected_batch_size' => 20, 'brewfather_ref' => 'ref-1']);
        BatchBottle::create(['batch_id' => $batch->id, 'bottle_id' => $bottle->id, 'filled_quantity' => 10]);

        $this->actingAs(User::factory()->create())
            ->delete(route('bottles.destroy', $bottle))
            ->assertRedirect(route('bottles'))
            ->assertSessionHas('error');

        $this->assertModelExists($bottle);
    }
}
