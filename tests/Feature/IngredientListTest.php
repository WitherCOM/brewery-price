<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class IngredientListTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('ingredients'))->assertRedirect(route('login'));
    }

    public function test_adding_stock_updates_quantity_and_weighted_average_price(): void
    {
        $ingredient = Ingredient::factory()->create(['current_quantity' => 10, 'current_unit_price' => 2]);

        $this->actingAs(User::factory()->create())
            ->post(route('ingredients.stock', $ingredient), ['quantity' => 10, 'unit_price' => 4])
            ->assertRedirect(route('ingredients'))
            ->assertSessionHas('success');

        $ingredient->refresh();
        $this->assertSame(20.0, $ingredient->current_quantity);
        $this->assertSame(3.0, $ingredient->current_unit_price);
        $this->assertSame(1, $ingredient->histories()->count());
    }

    public function test_adding_stock_validates_input(): void
    {
        $ingredient = Ingredient::factory()->create(['current_quantity' => 5]);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('ingredients.stock', $ingredient), [])
            ->assertSessionHasErrors(['quantity', 'unit_price']);
        $this->actingAs($user)->post(route('ingredients.stock', $ingredient), ['quantity' => 0, 'unit_price' => 1])
            ->assertSessionHasErrors('quantity');
        $this->actingAs($user)->post(route('ingredients.stock', $ingredient), ['quantity' => 1, 'unit_price' => -1])
            ->assertSessionHasErrors('unit_price');

        $this->assertSame(5.0, $ingredient->fresh()->current_quantity);
    }

    public function test_adding_stock_that_cancels_out_negative_stock_is_rejected(): void
    {
        $ingredient = Ingredient::factory()->create(['current_quantity' => -5, 'current_unit_price' => 2]);

        $this->actingAs(User::factory()->create())
            ->post(route('ingredients.stock', $ingredient), ['quantity' => 5, 'unit_price' => 3])
            ->assertSessionHasErrors('quantity');
    }

    public function test_ingredient_list_includes_history_count(): void
    {
        $ingredient = Ingredient::factory()->create(['current_quantity' => 10]);
        $ingredient->addStock(1, 2);

        $this->actingAs(User::factory()->create())
            ->get(route('ingredients'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('ingredients.0.historyCount', 1));
    }

    public function test_undo_restores_the_previous_values(): void
    {
        $ingredient = Ingredient::factory()->create(['current_quantity' => 10, 'current_unit_price' => 2]);
        $ingredient->addStock(10, 4);

        $this->actingAs(User::factory()->create())
            ->post(route('ingredients.undo', $ingredient))
            ->assertRedirect(route('ingredients'))
            ->assertSessionHas('success');

        $ingredient->refresh();
        $this->assertSame(10.0, $ingredient->current_quantity);
        $this->assertSame(2.0, $ingredient->current_unit_price);
        $this->assertSame(0, $ingredient->histories()->count());
    }

    public function test_undo_without_history_flashes_an_error(): void
    {
        $ingredient = Ingredient::factory()->create(['current_quantity' => 10]);

        $this->actingAs(User::factory()->create())
            ->post(route('ingredients.undo', $ingredient))
            ->assertRedirect(route('ingredients'))
            ->assertSessionHas('error');

        $this->assertSame(10.0, $ingredient->fresh()->current_quantity);
    }

    public function test_guest_cannot_undo(): void
    {
        $this->post(route('ingredients.undo', Ingredient::factory()->create()))
            ->assertRedirect(route('login'));
    }

    public function test_guest_cannot_add_stock(): void
    {
        $ingredient = Ingredient::factory()->create();

        $this->post(route('ingredients.stock', $ingredient), ['quantity' => 1, 'unit_price' => 1])
            ->assertRedirect(route('login'));
    }

    public function test_ingredients_are_listed_by_name(): void
    {
        Ingredient::factory()->create(['name' => 'Cascade']);
        Ingredient::factory()->create(['name' => 'Amarillo']);

        $this->actingAs(User::factory()->create())
            ->get(route('ingredients'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Ingredients')
                ->has('ingredients', 2)
                ->where('ingredients.0.name', 'Amarillo'));
    }
}
