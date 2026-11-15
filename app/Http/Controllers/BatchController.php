<?php

namespace App\Http\Controllers;

use App\Enum\Ingredient\Unit;
use App\Models\Batch;
use App\Models\BatchIngredient;
use App\Models\Bottle;
use App\Models\Ingredient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BatchController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();
        $bottles = Bottle::orderBy('name')->get();

        return Inertia::render('Batch/Index', [
            'batches' => Batch::with('batchIngredients')
                ->latest()
                ->get(['id', 'name', 'expected_batch_size', 'created_at'])
                ->map(fn (Batch $batch) => [
                    'id' => $batch->id,
                    'name' => $batch->name,
                    'total_price' => $user->applyProfit($batch->price),
                    'bottle_prices' => $bottles->map(fn (Bottle $bottle) => [
                        'name' => $bottle->name.' ('.$bottle->volume.'L)',
                        'price' => $batch->expected_batch_size > 0
                            ? $user->applyProfit($batch->price / $batch->expected_batch_size * $bottle->volume)
                            : null,
                    ]),
                    'createdAt' => $batch->created_at->toDateString(),
                ]),
        ]);
    }

    public function show(Batch $batch): Response
    {
        $batch->load('batchIngredients.ingredient', 'bottles');

        $assignedTo = $batch->batchIngredients->flatMap(
            fn (BatchIngredient $batchIngredient) => collect($batchIngredient->brewfather_ingredient_refs)
                ->mapWithKeys(fn (string $ref) => [$ref => $batchIngredient->ingredient->name])
        );

        $filledQuantities = $batch->bottles->mapWithKeys(
            fn (Bottle $bottle) => [$bottle->id => $bottle->pivot->filled_quantity]
        );

        return Inertia::render('Batch/Show', [
            'batch' => [
                'id' => $batch->id,
                'name' => $batch->name,
                'recipeName' => $batch->recipe['name'] ?? null,
                'travelCost' => $batch->travel_cost,
            ],
            'units' => array_column(Unit::cases(), 'name'),
            'batchIngredients' => $batch->batchIngredients->map(fn (BatchIngredient $batchIngredient) => [
                'id' => $batchIngredient->id,
                'name' => $batchIngredient->ingredient->name,
                'unit' => $batchIngredient->ingredient->unit,
                'isRecipe' => $batchIngredient->ingredient->unit === Unit::RECIPE_PACK->name,
                'billedQuantity' => $batchIngredient->billed_quantity,
                'billedUnitPrice' => $batchIngredient->billed_unit_price,
                'refs' => $batchIngredient->brewfather_ingredient_refs,
            ])->values(),
            'recipeItems' => $batch->recipeItems()->map(fn (array $item) => [
                ...$item,
                'assignedTo' => $item['id'] ? $assignedTo->get($item['id']) : null,
            ])->values(),
            'bottles' => Bottle::orderBy('name')
                ->get()
                ->map(fn (Bottle $bottle) => [
                    'id' => $bottle->id,
                    'name' => $bottle->name,
                    'volume' => $bottle->volume,
                    'icon' => $bottle->icon->value,
                    'filledQuantity' => $filledQuantities->get($bottle->id),
                    'actualPrice' => $batch->filled_volume > 0
                        ? auth()->user()->applyProfit($batch->price / $batch->filled_volume * $bottle->volume)
                        : null,
                ]),
            'ingredients' => Ingredient::orderBy('name')
                ->get()
                ->map(fn (Ingredient $ingredient) => [
                    'id' => $ingredient->id,
                    'name' => $ingredient->name,
                    'unit' => $ingredient->unit,
                    'unitPrice' => $ingredient->current_unit_price,
                ]),
        ]);
    }

    public function updateTravelCost(Request $request, Batch $batch): RedirectResponse
    {
        $data = $request->validate([
            'travel_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $batch->update($data);

        return redirect()->route('batches.show', $batch)->with('success', 'Travel cost saved.');
    }

    public function store(): RedirectResponse
    {
        if (! Batch::syncFromBrewFather()) {
            return redirect()->route('batches')->with('error', 'Add your Brewfather credentials before syncing.');
        }

        return redirect()->route('batches')->with('success', 'Batches synced from Brewfather.');
    }
}
