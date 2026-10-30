<?php

namespace App\Http\Controllers;

use App\Enum\Ingredient\Unit;
use App\Models\Batch;
use App\Models\BatchIngredient;
use App\Models\Ingredient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BatchIngredientController extends Controller
{
    public function store(Request $request, Batch $batch): RedirectResponse
    {
        $data = $request->validate([
            'ingredient_id' => ['required_without:new_ingredient', 'nullable', 'uuid', 'exists:ingredients,id'],
            'new_ingredient' => ['required_without:ingredient_id', 'nullable', 'array'],
            'new_ingredient.name' => ['required_with:new_ingredient', 'string', 'max:255'],
            'new_ingredient.unit' => ['required_with:new_ingredient', Rule::in(array_column(Unit::cases(), 'name'))],
            'new_ingredient.unit_price' => ['required_with:new_ingredient', 'numeric', 'min:0'],
            'refs' => ['required', 'array', 'min:1'],
            'refs.*' => ['string', 'distinct', Rule::in($this->recipeItemIds($batch))],
            'billed_quantity' => [Rule::requiredIf(count($request->input('refs', [])) > 1), 'nullable', 'numeric', 'gt:0'],
        ]);

        $newIngredient = $data['new_ingredient'] ?? null;
        $existing = $newIngredient ? null : Ingredient::findOrFail($data['ingredient_id']);
        $unit = $existing?->unit ?? $newIngredient['unit'];
        $isRecipe = count($data['refs']) > 1;

        if ($isRecipe && $unit !== Unit::RECIPE_PACK->name) {
            throw ValidationException::withMessages([
                $newIngredient ? 'new_ingredient.unit' : 'ingredient_id' => 'Multiple items can only be added to a recipe pack ingredient.',
            ]);
        }

        $this->ensureRefsAreFree($batch, $data['refs']);

        $quantity = $isRecipe
            ? $data['billed_quantity']
            : $batch->recipeItems()->firstWhere('id', $data['refs'][0])['quantity'];

        DB::transaction(function () use ($batch, $data, $newIngredient, $existing, $quantity) {
            $ingredient = $existing ?? Ingredient::create([
                'name' => $newIngredient['name'],
                'unit' => $newIngredient['unit'],
                'current_unit_price' => $newIngredient['unit_price'],
                'current_quantity' => 0,
            ]);

            $batch->batchIngredients()->create([
                'ingredient_id' => $ingredient->id,
                'billed_quantity' => $quantity,
                'billed_unit_price' => $ingredient->current_unit_price,
                'brewfather_ingredient_refs' => $data['refs'],
            ]);

            $ingredient->useIngredient((float) $quantity);
        });

        return redirect()->route('batches.show', $batch)->with('success', 'Ingredient added to the batch.');
    }

    public function destroy(Batch $batch, BatchIngredient $batchIngredient): RedirectResponse
    {
        abort_unless($batchIngredient->batch_id === $batch->id, 404);

        DB::transaction(fn () => $batchIngredient->delete());

        return redirect()->route('batches.show', $batch)->with('success', 'Ingredient removed from the batch.');
    }

    public function update(Request $request, Batch $batch, BatchIngredient $batchIngredient): RedirectResponse
    {
        abort_unless($batchIngredient->batch_id === $batch->id, 404);

        if ($batchIngredient->ingredient->unit !== Unit::RECIPE_PACK->name) {
            throw ValidationException::withMessages([
                'refs' => 'Only recipe pack ingredients can be edited.',
            ]);
        }

        $data = $request->validate([
            'refs' => ['required', 'array', 'min:1'],
            'refs.*' => ['string', 'distinct', Rule::in($this->recipeItemIds($batch))],
            'billed_quantity' => ['required', 'numeric', 'gt:0'],
        ]);

        $this->ensureRefsAreFree($batch, $data['refs'], $batchIngredient);

        $batchIngredient->update([
            'billed_quantity' => $data['billed_quantity'],
            'brewfather_ingredient_refs' => $data['refs'],
        ]);

        return redirect()->route('batches.show', $batch)->with('success', 'Recipe updated.');
    }

    /**
     * @return list<string>
     */
    private function recipeItemIds(Batch $batch): array
    {
        return $batch->recipeItems()->pluck('id')->filter()->values()->all();
    }

    /**
     * @param  list<string>  $refs
     *
     * @throws ValidationException
     */
    private function ensureRefsAreFree(Batch $batch, array $refs, ?BatchIngredient $except = null): void
    {
        $taken = $batch->batchIngredients()
            ->when($except, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->get()
            ->flatMap(fn (BatchIngredient $batchIngredient) => $batchIngredient->brewfather_ingredient_refs)
            ->all();

        if (array_intersect($refs, $taken) !== []) {
            throw ValidationException::withMessages([
                'refs' => 'Some selected items are already added to this batch.',
            ]);
        }
    }
}
