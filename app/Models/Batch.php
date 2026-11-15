<?php

namespace App\Models;

use App\Services\Brewfather;
use Database\Factories\BatchFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class Batch extends Model
{
    /** @use HasFactory<BatchFactory> */
    use HasFactory, HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'recipe',
        'brewfather_ref',
        'created_at',
        'expected_batch_size',
        'travel_cost',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recipe' => 'array',
            'travel_cost' => 'float',
        ];
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'batch_ingredient')
            ->using(BatchIngredient::class)
            ->withPivot(['id', 'billed_quantity', 'billed_unit_price'])
            ->withTimestamps();
    }

    public function bottles(): BelongsToMany
    {
        return $this->belongsToMany(Bottle::class, 'batch_bottle')
            ->using(BatchBottle::class)
            ->withPivot(['id', 'filled_quantity', 'used_quantity'])
            ->withTimestamps();
    }

    public function batchIngredients(): HasMany
    {
        return $this->hasMany(BatchIngredient::class);
    }

    /**
     * Total cost of the ingredients billed to this batch.
     *
     * @return Attribute<float, never>
     */
    protected function price(): Attribute
    {
        return Attribute::get(fn (): float => $this->batchIngredients->sum(
            fn (BatchIngredient $batchIngredient) => $batchIngredient->billed_quantity * $batchIngredient->billed_unit_price
        ));
    }

    /**
     * Total volume in litres of everything filled from this batch.
     *
     * @return Attribute<float, never>
     */
    protected function filledVolume(): Attribute
    {
        return Attribute::get(fn (): float => $this->bottles->sum(
            fn (Bottle $bottle) => $bottle->pivot->filled_quantity * $bottle->volume
        ));
    }

    /**
     * The Brewfather ingredients of this batch's recipe as a flat list.
     *
     * @return Collection<int, array{id: ?string, name: string, quantity: float|int, type: string}>
     */
    public function recipeItems(): Collection
    {
        return collect(['fermentables', 'hops', 'miscs', 'yeasts'])
            ->flatMap(fn (string $type) => collect($this->recipe[$type] ?? [])
                ->map(fn (array $item) => [
                    'id' => $item['id'] ?? null,
                    'name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'type' => $type,
                ]));
    }

    /**
     * Import the authenticated user's completed Brewfather batches.
     *
     * @return bool false when the user has no Brewfather credentials
     */
    public static function syncFromBrewFather(): bool
    {
        $user = auth()->user();

        if (! $user || ! $user->brewfather_user_id || ! $user->brewfather_api_key) {
            return false;
        }

        $brewFatherSvc = new Brewfather($user->brewfather_user_id, $user->brewfather_api_key);
        foreach ($brewFatherSvc->getBatchesWithBOM() as $remoteBatch) {
            static::updateOrCreate(
                ['brewfather_ref' => $remoteBatch['id']],
                [
                    'name' => $remoteBatch['name'],
                    'recipe' => [
                        'name' => $remoteBatch['recipe_name'],
                        'hops' => $remoteBatch['hops'],
                        'fermentables' => $remoteBatch['fermentables'],
                        'miscs' => $remoteBatch['miscs'],
                        'yeasts' => $remoteBatch['yeasts'],
                    ],
                    'expected_batch_size' => $remoteBatch['expected_batch_size'],
                    'created_at' => $remoteBatch['brew_date']
                        ? Carbon::createFromTimestampMs($remoteBatch['brew_date'])
                        : now(),
                ],
            );
        }

        return true;
    }
}
