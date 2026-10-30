<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngredientHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_using_an_ingredient_stores_the_previous_values(): void
    {
        $ingredient = Ingredient::factory()->create(['current_quantity' => 10, 'current_unit_price' => 2.5]);

        $ingredient->useIngredient(3);

        $history = $ingredient->histories()->sole();
        $this->assertSame(10.0, $history->quantity);
        $this->assertSame(2.5, $history->unit_price);
        $this->assertSame(7.0, $ingredient->fresh()->current_quantity);
    }

    public function test_adding_stock_stores_the_previous_values(): void
    {
        $ingredient = Ingredient::factory()->create(['current_quantity' => 10, 'current_unit_price' => 2]);

        $ingredient->addStock(10, 4);

        $history = $ingredient->histories()->sole();
        $this->assertSame(10.0, $history->quantity);
        $this->assertSame(2.0, $history->unit_price);
    }

    public function test_plain_updates_and_creation_do_not_create_history(): void
    {
        $ingredient = Ingredient::factory()->create();
        $ingredient->update(['name' => 'Renamed', 'current_quantity' => 99]);

        $this->assertSame(0, $ingredient->histories()->count());
    }

    public function test_undo_restores_the_latest_history_and_removes_it(): void
    {
        $ingredient = Ingredient::factory()->create(['current_quantity' => 10, 'current_unit_price' => 2]);
        $ingredient->addStock(10, 4);
        $ingredient->useIngredient(5);

        $ingredient->undo();

        $ingredient->refresh();
        $this->assertSame(20.0, $ingredient->current_quantity);
        $this->assertSame(3.0, $ingredient->current_unit_price);
        $this->assertSame(1, $ingredient->histories()->count());

        $ingredient->undo();

        $ingredient->refresh();
        $this->assertSame(10.0, $ingredient->current_quantity);
        $this->assertSame(2.0, $ingredient->current_unit_price);
        $this->assertSame(0, $ingredient->histories()->count());
    }

    public function test_history_count_attribute_counts_history_entries(): void
    {
        $ingredient = Ingredient::factory()->create(['current_quantity' => 10]);
        $this->assertSame(0, $ingredient->history_count);

        $ingredient->useIngredient(1);
        $ingredient->useIngredient(1);

        $this->assertSame(2, $ingredient->history_count);
        $this->assertSame(2, Ingredient::withCount('histories')->find($ingredient->id)->history_count);
    }

    public function test_undo_stock_is_the_inverse_of_add_stock(): void
    {
        $ingredient = Ingredient::factory()->create(['current_quantity' => 10, 'current_unit_price' => 2]);
        $ingredient->addStock(10, 4);
        $ingredient->addStock(5, 8);

        $ingredient->undoStock();
        $ingredient->refresh();
        $this->assertEqualsWithDelta(20.0, $ingredient->current_quantity, 1e-9);
        $this->assertEqualsWithDelta(3.0, $ingredient->current_unit_price, 1e-9);

        $ingredient->undoStock();
        $ingredient->refresh();
        $this->assertEqualsWithDelta(10.0, $ingredient->current_quantity, 1e-9);
        $this->assertEqualsWithDelta(2.0, $ingredient->current_unit_price, 1e-9);
        $this->assertSame(0, $ingredient->histories()->count());
    }

    public function test_undo_stock_back_to_zero_keeps_the_price(): void
    {
        $ingredient = Ingredient::factory()->create(['current_quantity' => 0, 'current_unit_price' => 0]);
        $ingredient->addStock(10, 4);

        $ingredient->undoStock();
        $ingredient->refresh();

        $this->assertEqualsWithDelta(0.0, $ingredient->current_quantity, 1e-9);
        $this->assertEqualsWithDelta(4.0, $ingredient->current_unit_price, 1e-9);
    }

    public function test_undo_without_history_changes_nothing(): void
    {
        $ingredient = Ingredient::factory()->create(['current_quantity' => 10, 'current_unit_price' => 2]);

        $ingredient->undo();

        $ingredient->refresh();
        $this->assertSame(10.0, $ingredient->current_quantity);
        $this->assertSame(2.0, $ingredient->current_unit_price);
    }
}
