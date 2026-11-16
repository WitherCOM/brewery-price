<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class IngredientController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Ingredients', [
            'ingredients' => Ingredient::withCount('histories')
                ->orderBy('name')
                ->get()
                ->map(fn (Ingredient $ingredient) => [
                    'id' => $ingredient->id,
                    'name' => $ingredient->name,
                    'quantity' => $ingredient->current_quantity,
                    'unitPrice' => $ingredient->current_unit_price,
                    'unit' => $ingredient->unit,
                    'historyCount' => $ingredient->history_count,
                ]),
        ]);
    }

    public function undo(Ingredient $ingredient): RedirectResponse
    {
        if ($ingredient->history_count === 0) {
            return redirect()->route('ingredients')->with('error', "Nothing to undo for {$ingredient->name}.");
        }

        $ingredient->undoStock();

        return redirect()->route('ingredients')->with('success', "Last change to {$ingredient->name} undone.");
    }

    public function addStock(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        if ($ingredient->current_quantity + $data['quantity'] == 0) {
            throw ValidationException::withMessages([
                'quantity' => 'The resulting stock cannot be zero.',
            ]);
        }

        $ingredient->addStock((float) $data['quantity'], (float) $data['unit_price']);

        return redirect()->route('ingredients')->with('success', "Stock added to {$ingredient->name}.");
    }
}
