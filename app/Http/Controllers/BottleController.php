<?php

namespace App\Http\Controllers;

use App\Enum\Bottle\Icon;
use App\Models\Bottle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BottleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Bottle/Index', [
            'bottles' => Bottle::orderBy('name')
                ->get()
                ->map(fn (Bottle $bottle) => [
                    'id' => $bottle->id,
                    'name' => $bottle->name,
                    'volume' => $bottle->volume,
                    'icon' => $bottle->icon->value,
                ]),
            'icons' => array_column(Icon::cases(), 'value'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Bottle::create($this->validated($request));

        return redirect()->route('bottles')->with('success', 'Bottle created.');
    }

    public function update(Request $request, Bottle $bottle): RedirectResponse
    {
        $bottle->update($this->validated($request));

        return redirect()->route('bottles')->with('success', 'Bottle updated.');
    }

    public function destroy(Bottle $bottle): RedirectResponse
    {
        if ($bottle->batches()->exists()) {
            return redirect()->route('bottles')->with('error', "{$bottle->name} is used by a batch and can't be deleted.");
        }

        $bottle->delete();

        return redirect()->route('bottles')->with('success', 'Bottle deleted.');
    }

    /**
     * @return array{name: string, volume: float|int|string, icon: string}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'volume' => ['required', 'numeric', 'gt:0'],
            'icon' => ['required', Rule::enum(Icon::class)],
        ]);
    }
}
