<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BatchBottle;
use App\Models\BatchIngredient;
use App\Models\Bottle;
use App\Models\Ingredient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BatchBottleTest extends TestCase
{
    use RefreshDatabase;

    private function makeBatch(): Batch
    {
        return Batch::create(['name' => 'B', 'recipe' => [], 'expected_batch_size' => 20, 'brewfather_ref' => 'ref-1']);
    }

    public function test_index_shows_total_price_and_estimated_price_per_bottle(): void
    {
        $batch = $this->makeBatch();
        BatchIngredient::create([
            'batch_id' => $batch->id,
            'ingredient_id' => Ingredient::factory()->create()->id,
            'billed_quantity' => 10,
            'billed_unit_price' => 4,
        ]);
        Bottle::factory()->create(['name' => 'Bottle', 'volume' => 0.5]);

        $this->actingAs(User::factory()->create())
            ->get(route('batches'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Batch/Index')
                ->where('batches.0.total_price', 40)
                ->where('batches.0.bottle_prices.0.name', 'Bottle (0.5L)')
                ->where('batches.0.bottle_prices.0.price', 1));
    }

    public function test_show_lists_all_bottles_with_filled_quantities(): void
    {
        $batch = $this->makeBatch();
        $keg = Bottle::factory()->create(['name' => 'Keg']);
        Bottle::factory()->create(['name' => 'Bottle']);
        BatchBottle::create(['batch_id' => $batch->id, 'bottle_id' => $keg->id, 'filled_quantity' => 4]);

        $this->actingAs(User::factory()->create())
            ->get(route('batches.show', $batch))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Batch/Show')
                ->has('bottles', 2)
                ->where('bottles.0.name', 'Bottle')
                ->where('bottles.0.filledQuantity', null)
                ->where('bottles.1.name', 'Keg')
                ->where('bottles.1.filledQuantity', 4));
    }

    public function test_filled_volume_sums_filled_quantity_times_volume(): void
    {
        $batch = $this->makeBatch();
        $keg = Bottle::factory()->create(['volume' => 19]);
        $bottle = Bottle::factory()->create(['volume' => 0.5]);
        BatchBottle::create(['batch_id' => $batch->id, 'bottle_id' => $keg->id, 'filled_quantity' => 2]);
        BatchBottle::create(['batch_id' => $batch->id, 'bottle_id' => $bottle->id, 'filled_quantity' => 10]);

        $this->assertSame(43.0, $batch->filled_volume);
        $this->assertSame(0.0, $this->makeBatchWithRef('ref-2')->filled_volume);
    }

    public function test_price_sums_billed_quantity_times_billed_unit_price(): void
    {
        $batch = $this->makeBatch();
        $malt = Ingredient::factory()->create();
        $hop = Ingredient::factory()->create();
        BatchIngredient::create([
            'batch_id' => $batch->id,
            'ingredient_id' => $malt->id,
            'billed_quantity' => 5,
            'billed_unit_price' => 2,
        ]);
        BatchIngredient::create([
            'batch_id' => $batch->id,
            'ingredient_id' => $hop->id,
            'billed_quantity' => 0.5,
            'billed_unit_price' => 30,
        ]);

        $this->assertSame(25.0, $batch->price);
        $this->assertSame(0.0, $this->makeBatchWithRef('ref-2')->price);
    }

    private function makeBatchWithRef(string $ref): Batch
    {
        return Batch::create(['name' => 'B', 'recipe' => [], 'expected_batch_size' => 20, 'brewfather_ref' => $ref]);
    }

    public function test_show_calculates_actual_price_per_bottle_from_filled_volume(): void
    {
        $batch = $this->makeBatch();
        BatchIngredient::create([
            'batch_id' => $batch->id,
            'ingredient_id' => Ingredient::factory()->create()->id,
            'billed_quantity' => 10,
            'billed_unit_price' => 4,
        ]);
        $keg = Bottle::factory()->create(['name' => 'Keg', 'volume' => 5]);
        $bottle = Bottle::factory()->create(['name' => 'Bottle', 'volume' => 0.5]);
        BatchBottle::create(['batch_id' => $batch->id, 'bottle_id' => $keg->id, 'filled_quantity' => 4]);
        BatchBottle::create(['batch_id' => $batch->id, 'bottle_id' => $bottle->id, 'filled_quantity' => 40]);

        // price 40 over 40 L filled = 1 per litre
        $this->actingAs(User::factory()->create())
            ->get(route('batches.show', $batch))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('bottles.0.actualPrice', 0.5)
                ->where('bottles.1.actualPrice', 5));
    }

    public function test_profit_is_included_in_total_and_bottle_prices(): void
    {
        $batch = $this->makeBatch();
        BatchIngredient::create([
            'batch_id' => $batch->id,
            'ingredient_id' => Ingredient::factory()->create()->id,
            'billed_quantity' => 10,
            'billed_unit_price' => 4,
        ]);
        $bottle = Bottle::factory()->create(['volume' => 0.5]);
        BatchBottle::create(['batch_id' => $batch->id, 'bottle_id' => $bottle->id, 'filled_quantity' => 40]);
        $user = User::factory()->create(['profit' => 50]);

        // cost 40, expected size 20 L, filled 20 L: 1 per bottle at cost
        $this->actingAs($user)->get(route('batches'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('batches.0.total_price', 60)
                ->where('batches.0.bottle_prices.0.price', 1.5));

        $this->actingAs($user)->get(route('batches.show', $batch))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('bottles.0.actualPrice', 1.5));
    }

    public function test_travel_cost_defaults_to_zero_and_can_be_edited(): void
    {
        $batch = $this->makeBatch();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('batches.show', $batch))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('batch.travelCost', 0));

        $this->actingAs($user)
            ->patch(route('batches.travel_cost.update', $batch), ['travel_cost' => 12.5])
            ->assertRedirect(route('batches.show', $batch))
            ->assertSessionHas('success');

        $this->assertSame(12.5, $batch->refresh()->travel_cost);
    }

    public function test_travel_cost_is_validated(): void
    {
        $this->actingAs(User::factory()->create())
            ->patch(route('batches.travel_cost.update', $this->makeBatch()), ['travel_cost' => -5])
            ->assertSessionHasErrors('travel_cost');
    }

    public function test_actual_price_is_null_when_nothing_is_filled(): void
    {
        $batch = $this->makeBatch();
        Bottle::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('batches.show', $batch))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('bottles.0.actualPrice', null));
    }

    public function test_filled_quantities_are_saved_to_the_pivot(): void
    {
        $batch = $this->makeBatch();
        $keg = Bottle::factory()->create();
        $bottle = Bottle::factory()->create();
        $skipped = Bottle::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('batches.bottles.update', $batch), [
                'bottles' => [$keg->id => 3, $bottle->id => 40, $skipped->id => ''],
            ])
            ->assertRedirect(route('batches.show', $batch))
            ->assertSessionHas('success');

        $this->assertSame(3, $batch->bottles()->find($keg->id)->pivot->filled_quantity);
        $this->assertSame(40, $batch->bottles()->find($bottle->id)->pivot->filled_quantity);
        $this->assertNull($batch->bottles()->find($skipped->id));
    }

    public function test_existing_filled_quantity_is_updated_and_used_quantity_kept(): void
    {
        $batch = $this->makeBatch();
        $bottle = Bottle::factory()->create();
        BatchBottle::create([
            'batch_id' => $batch->id,
            'bottle_id' => $bottle->id,
            'filled_quantity' => 10,
            'used_quantity' => 2,
        ]);

        $this->actingAs(User::factory()->create())
            ->put(route('batches.bottles.update', $batch), ['bottles' => [$bottle->id => 12]]);

        $pivot = BatchBottle::firstWhere('bottle_id', $bottle->id);
        $this->assertSame(12, $pivot->filled_quantity);
        $this->assertSame(2, $pivot->used_quantity);
        $this->assertSame(1, BatchBottle::count());
    }

    public function test_quantities_are_validated(): void
    {
        $batch = $this->makeBatch();
        $bottle = Bottle::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('batches.bottles.update', $batch), ['bottles' => [$bottle->id => -1]])
            ->assertSessionHasErrors("bottles.{$bottle->id}");

        $this->assertSame(0, BatchBottle::count());
    }

    public function test_guest_cannot_save_bottling(): void
    {
        $this->put(route('batches.bottles.update', $this->makeBatch()), [])->assertRedirect(route('login'));
    }
}
