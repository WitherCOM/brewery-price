<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BatchSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_sync(): void
    {
        $this->post('/batches')->assertRedirect(route('login'));
    }

    public function test_batches_page_lists_batches(): void
    {
        Batch::create(['name' => 'IPA', 'recipe' => [], 'expected_batch_size' => 20, 'brewfather_ref' => 'ref-1']);

        $this->actingAs(User::factory()->create())
            ->get(route('batches'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Batch/Index')
                ->has('batches', 1));
    }

    public function test_batch_page_shows_recipe_ingredients(): void
    {
        $batch = Batch::create([
            'name' => 'IPA',
            'expected_batch_size' => 20, 'brewfather_ref' => 'ref-1',
            'recipe' => ['hops' => [['id' => 'h1', 'name' => 'Citra', 'quantity' => 20]]],
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('batches.show', $batch))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Batch/Show')
                ->where('batch.name', 'IPA')
                ->has('recipeItems', 1)
                ->where('recipeItems.0.name', 'Citra')
                ->has('batchIngredients', 0));
    }

    public function test_sync_imports_batches_from_brewfather(): void
    {
        Http::fake([
            'api.brewfather.app/*' => Http::response([[
                '_id' => 'remote-1',
                'name' => 'Batch #',
                'batchNo' => 7,
                'recipe' => ['name' => 'Pale Ale', 'batchSize' => 20],
                'batchFermentables' => [['_id' => 'f1', 'name' => 'Pale Malt', 'amount' => 5]],
                'batchHops' => [['_id' => 'h1', 'name' => 'Cascade', 'amount' => 30]],
                'batchMiscs' => [],
                'batchYeasts' => [['_id' => 'y1', 'name' => 'US-05', 'amount' => 1]],
            ]]),
        ]);

        $user = User::factory()->create([
            'brewfather_user_id' => 'uid',
            'brewfather_api_key' => 'key',
        ]);

        $this->actingAs($user)
            ->post('/batches')
            ->assertRedirect(route('batches'))
            ->assertSessionHas('success');

        $batch = Batch::where('brewfather_ref', 'remote-1')->firstOrFail();
        $this->assertSame('Pale Malt', $batch->recipe['fermentables'][0]['name']);
        $this->assertSame('Pale Ale', $batch->recipe['name']);
    }

    public function test_sync_without_credentials_flashes_an_error(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/batches')
            ->assertRedirect(route('batches'))
            ->assertSessionHas('error');

        $this->assertSame(0, Batch::count());
    }
}
