<?php

namespace Tests\Feature;

use App\Enum\Ingredient\Unit;
use App\Models\Batch;
use App\Models\BatchIngredient;
use App\Models\Ingredient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BatchIngredientTest extends TestCase
{
    use RefreshDatabase;

    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->batch = Batch::create([
            'name' => 'IPA',
            'expected_batch_size' => 20, 'brewfather_ref' => 'ref-1',
            'recipe' => [
                'fermentables' => [
                    ['id' => 'f1', 'name' => 'Pale Malt', 'quantity' => 5],
                    ['id' => 'f2', 'name' => 'Munich Malt', 'quantity' => 1],
                ],
                'hops' => [['id' => 'h1', 'name' => 'Cascade', 'quantity' => 30]],
            ],
        ]);

        $this->actingAs(User::factory()->create());
    }

    private function ingredient(Unit $unit = Unit::WEIGHT, float $price = 4.5): Ingredient
    {
        return Ingredient::factory()->create(['unit' => $unit->name, 'current_unit_price' => $price]);
    }

    public function test_single_item_uses_recipe_quantity_and_ingredient_price(): void
    {
        $ingredient = $this->ingredient();

        $this->post(route('batches.ingredients.store', $this->batch), [
            'ingredient_id' => $ingredient->id,
            'refs' => ['f1'],
        ])->assertRedirect(route('batches.show', $this->batch));

        $batchIngredient = $this->batch->batchIngredients()->sole();
        $this->assertSame($ingredient->id, $batchIngredient->ingredient_id);
        $this->assertSame(5.0, $batchIngredient->billed_quantity);
        $this->assertSame(4.5, $batchIngredient->billed_unit_price);
        $this->assertSame(['f1'], $batchIngredient->brewfather_ingredient_refs);
    }

    public function test_creating_a_batch_ingredient_reduces_the_stock_by_the_billed_quantity(): void
    {
        $ingredient = $this->ingredient();
        $ingredient->update(['current_quantity' => 20]);

        $this->post(route('batches.ingredients.store', $this->batch), [
            'ingredient_id' => $ingredient->id,
            'refs' => ['f1'],
        ]);

        $this->assertSame(15.0, $ingredient->fresh()->current_quantity);
    }

    public function test_rejected_request_leaves_the_stock_untouched(): void
    {
        $ingredient = $this->ingredient();
        $ingredient->update(['current_quantity' => 20]);

        $this->post(route('batches.ingredients.store', $this->batch), [
            'ingredient_id' => $ingredient->id,
            'refs' => ['f1', 'f2'],
            'billed_quantity' => 2,
        ])->assertSessionHasErrors('ingredient_id');

        $this->assertSame(20.0, $ingredient->fresh()->current_quantity);
    }

    public function test_new_ingredient_goes_negative_by_the_billed_quantity(): void
    {
        $this->post(route('batches.ingredients.store', $this->batch), [
            'new_ingredient' => ['name' => 'Pale Malt', 'unit' => Unit::WEIGHT->name, 'unit_price' => 3.2],
            'refs' => ['f1'],
        ]);

        $this->assertSame(-5.0, Ingredient::where('name', 'Pale Malt')->sole()->current_quantity);
    }

    public function test_multiple_items_form_a_recipe_with_a_typed_quantity(): void
    {
        $ingredient = $this->ingredient(Unit::RECIPE_PACK);

        $this->post(route('batches.ingredients.store', $this->batch), [
            'ingredient_id' => $ingredient->id,
            'refs' => ['f1', 'f2'],
            'billed_quantity' => 2,
        ])->assertSessionHasNoErrors();

        $batchIngredient = $this->batch->batchIngredients()->sole();
        $this->assertSame(2.0, $batchIngredient->billed_quantity);
        $this->assertSame(['f1', 'f2'], $batchIngredient->brewfather_ingredient_refs);
    }

    public function test_new_ingredient_is_created_and_added(): void
    {
        $this->post(route('batches.ingredients.store', $this->batch), [
            'new_ingredient' => ['name' => 'Pale Malt', 'unit' => Unit::WEIGHT->name, 'unit_price' => 3.2],
            'refs' => ['f1'],
        ])->assertSessionHasNoErrors();

        $ingredient = Ingredient::where('name', 'Pale Malt')->sole();
        $this->assertSame(3.2, $ingredient->current_unit_price);
        $this->assertSame(Unit::WEIGHT->name, $ingredient->unit);

        $batchIngredient = $this->batch->batchIngredients()->sole();
        $this->assertSame($ingredient->id, $batchIngredient->ingredient_id);
        $this->assertSame(5.0, $batchIngredient->billed_quantity);
        $this->assertSame(3.2, $batchIngredient->billed_unit_price);
    }

    public function test_new_recipe_pack_ingredient_can_be_created_for_multiple_items(): void
    {
        $this->post(route('batches.ingredients.store', $this->batch), [
            'new_ingredient' => ['name' => 'Pale Ale', 'unit' => Unit::RECIPE_PACK->name, 'unit_price' => 20],
            'refs' => ['f1', 'f2'],
            'billed_quantity' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame(['f1', 'f2'], $this->batch->batchIngredients()->sole()->brewfather_ingredient_refs);
    }

    public function test_new_ingredient_requires_name_unit_and_price(): void
    {
        $this->post(route('batches.ingredients.store', $this->batch), [
            'new_ingredient' => ['name' => ''],
            'refs' => ['f1'],
        ])->assertSessionHasErrors(['new_ingredient.name', 'new_ingredient.unit', 'new_ingredient.unit_price']);

        $this->post(route('batches.ingredients.store', $this->batch), ['refs' => ['f1']])
            ->assertSessionHasErrors('ingredient_id');

        $this->assertSame(0, Ingredient::count());
    }

    public function test_new_ingredient_is_not_created_when_the_batch_ingredient_is_rejected(): void
    {
        $this->post(route('batches.ingredients.store', $this->batch), [
            'new_ingredient' => ['name' => 'Malt', 'unit' => Unit::WEIGHT->name, 'unit_price' => 1],
            'refs' => ['f1', 'f2'],
            'billed_quantity' => 1,
        ])->assertSessionHasErrors('new_ingredient.unit');

        $this->assertSame(0, Ingredient::count());
    }

    public function test_recipe_requires_a_billed_quantity(): void
    {
        $this->post(route('batches.ingredients.store', $this->batch), [
            'ingredient_id' => $this->ingredient(Unit::RECIPE_PACK)->id,
            'refs' => ['f1', 'f2'],
        ])->assertSessionHasErrors('billed_quantity');
    }

    public function test_multiple_items_require_a_recipe_pack_ingredient(): void
    {
        $this->post(route('batches.ingredients.store', $this->batch), [
            'ingredient_id' => $this->ingredient(Unit::WEIGHT)->id,
            'refs' => ['f1', 'f2'],
            'billed_quantity' => 2,
        ])->assertSessionHasErrors('ingredient_id');

        $this->assertSame(0, $this->batch->batchIngredients()->count());
    }

    public function test_item_cannot_be_added_twice_or_come_from_another_recipe(): void
    {
        $ingredient = $this->ingredient();
        $this->post(route('batches.ingredients.store', $this->batch), ['ingredient_id' => $ingredient->id, 'refs' => ['f1']]);

        $this->post(route('batches.ingredients.store', $this->batch), ['ingredient_id' => $ingredient->id, 'refs' => ['f1']])
            ->assertSessionHasErrors('refs');
        $this->post(route('batches.ingredients.store', $this->batch), ['ingredient_id' => $ingredient->id, 'refs' => ['unknown']])
            ->assertSessionHasErrors('refs.0');

        $this->assertSame(1, $this->batch->batchIngredients()->count());
    }

    public function test_recipe_refs_can_be_added_and_removed(): void
    {
        $batchIngredient = $this->batch->batchIngredients()->create([
            'ingredient_id' => $this->ingredient(Unit::RECIPE_PACK)->id,
            'billed_quantity' => 2,
            'billed_unit_price' => 4.5,
            'brewfather_ingredient_refs' => ['f1', 'f2'],
        ]);

        $this->patch(route('batches.ingredients.update', [$this->batch, $batchIngredient]), [
            'refs' => ['f2', 'h1'],
            'billed_quantity' => 3,
        ])->assertSessionHasNoErrors();

        $batchIngredient->refresh();
        $this->assertSame(['f2', 'h1'], $batchIngredient->brewfather_ingredient_refs);
        $this->assertSame(3.0, $batchIngredient->billed_quantity);
    }

    public function test_recipe_cannot_take_items_assigned_elsewhere_and_needs_at_least_one(): void
    {
        $this->batch->batchIngredients()->create([
            'ingredient_id' => $this->ingredient()->id,
            'billed_quantity' => 30,
            'billed_unit_price' => 1,
            'brewfather_ingredient_refs' => ['h1'],
        ]);
        $recipe = $this->batch->batchIngredients()->create([
            'ingredient_id' => $this->ingredient(Unit::RECIPE_PACK)->id,
            'billed_quantity' => 2,
            'billed_unit_price' => 4.5,
            'brewfather_ingredient_refs' => ['f1', 'f2'],
        ]);
        $url = route('batches.ingredients.update', [$this->batch, $recipe]);

        $this->patch($url, ['refs' => ['f1', 'h1'], 'billed_quantity' => 2])->assertSessionHasErrors('refs');
        $this->patch($url, ['refs' => [], 'billed_quantity' => 2])->assertSessionHasErrors('refs');
    }

    public function test_only_recipe_pack_batch_ingredients_can_be_edited(): void
    {
        $single = $this->batch->batchIngredients()->create([
            'ingredient_id' => $this->ingredient()->id,
            'billed_quantity' => 5,
            'billed_unit_price' => 4.5,
            'brewfather_ingredient_refs' => ['f1'],
        ]);

        $this->patch(route('batches.ingredients.update', [$this->batch, $single]), [
            'refs' => ['f1', 'f2'],
            'billed_quantity' => 5,
        ])->assertSessionHasErrors('refs');
    }

    public function test_removing_a_batch_ingredient_returns_stock_at_the_billed_price(): void
    {
        $ingredient = $this->ingredient(Unit::WEIGHT, 4);
        $ingredient->update(['current_quantity' => 10]);
        $batchIngredient = $this->batch->batchIngredients()->create([
            'ingredient_id' => $ingredient->id,
            'billed_quantity' => 10,
            'billed_unit_price' => 2,
            'brewfather_ingredient_refs' => ['f1'],
        ]);

        $this->delete(route('batches.ingredients.destroy', [$this->batch, $batchIngredient]))
            ->assertRedirect(route('batches.show', $this->batch))
            ->assertSessionHas('success');

        $ingredient->refresh();
        $this->assertModelMissing($batchIngredient);
        $this->assertSame(0, $ingredient->histories()->count());
        $this->assertEqualsWithDelta(20.0, $ingredient->current_quantity, 1e-9);
        $this->assertEqualsWithDelta(3.0, $ingredient->current_unit_price, 1e-9);
    }

    public function test_removing_the_whole_negative_stock_does_not_divide_by_zero(): void
    {
        $this->post(route('batches.ingredients.store', $this->batch), [
            'new_ingredient' => ['name' => 'Pale Malt', 'unit' => Unit::WEIGHT->name, 'unit_price' => 3],
            'refs' => ['f1'],
        ]);
        $batchIngredient = $this->batch->batchIngredients()->sole();

        $this->delete(route('batches.ingredients.destroy', [$this->batch, $batchIngredient]))
            ->assertSessionHasNoErrors();

        $ingredient = Ingredient::where('name', 'Pale Malt')->sole();
        $this->assertEqualsWithDelta(0.0, $ingredient->current_quantity, 1e-9);
        $this->assertEqualsWithDelta(3.0, $ingredient->current_unit_price, 1e-9);
    }

    public function test_removed_items_become_available_again(): void
    {
        $this->post(route('batches.ingredients.store', $this->batch), [
            'ingredient_id' => $this->ingredient()->id,
            'refs' => ['f1'],
        ]);
        $this->delete(route('batches.ingredients.destroy', [$this->batch, $this->batch->batchIngredients()->sole()]));

        $this->get(route('batches.show', $this->batch))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('recipeItems.0.assignedTo', null)
                ->has('batchIngredients', 0));
    }

    public function test_batch_ingredient_of_another_batch_cannot_be_removed(): void
    {
        $other = Batch::create(['name' => 'Other', 'expected_batch_size' => 20, 'brewfather_ref' => 'ref-2', 'recipe' => []]);
        $foreign = $other->batchIngredients()->create([
            'ingredient_id' => $this->ingredient()->id,
            'billed_quantity' => 1,
            'billed_unit_price' => 1,
            'brewfather_ingredient_refs' => [],
        ]);

        $this->delete(route('batches.ingredients.destroy', [$this->batch, $foreign]))->assertNotFound();
        $this->assertModelExists($foreign);
    }

    public function test_guest_cannot_remove_a_batch_ingredient(): void
    {
        auth()->logout();

        $this->delete('/batches/'.$this->batch->id.'/ingredients/x')->assertRedirect(route('login'));
    }

    public function test_batch_ingredient_of_another_batch_is_not_found(): void
    {
        $other = Batch::create(['name' => 'Other', 'expected_batch_size' => 20, 'brewfather_ref' => 'ref-2', 'recipe' => []]);
        $foreign = $other->batchIngredients()->create([
            'ingredient_id' => $this->ingredient(Unit::RECIPE_PACK)->id,
            'billed_quantity' => 1,
            'billed_unit_price' => 1,
            'brewfather_ingredient_refs' => [],
        ]);

        $this->patch(route('batches.ingredients.update', [$this->batch, $foreign]), [
            'refs' => ['f1'],
            'billed_quantity' => 1,
        ])->assertNotFound();
    }

    public function test_show_marks_assigned_recipe_items(): void
    {
        $ingredient = $this->ingredient();
        $ingredient->update(['name' => 'Pale Malt 2-row']);
        BatchIngredient::create([
            'batch_id' => $this->batch->id,
            'ingredient_id' => $ingredient->id,
            'billed_quantity' => 5,
            'billed_unit_price' => 4.5,
            'brewfather_ingredient_refs' => ['f1'],
        ]);

        $this->get(route('batches.show', $this->batch))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('batchIngredients', 1)
                ->where('recipeItems.0.assignedTo', 'Pale Malt 2-row')
                ->where('recipeItems.1.assignedTo', null));
    }
}
