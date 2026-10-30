<?php

namespace App\Models;

use Database\Factories\IngredientFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    /** @use HasFactory<IngredientFactory> */
    use HasFactory, HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'current_quantity',
        'current_unit_price',
        'unit',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'current_quantity' => 'float',
            'current_unit_price' => 'float',
        ];
    }

    /**
     * Number of history entries; reuses `withCount('histories')` when it was loaded.
     *
     * @return Attribute<int, never>
     */
    protected function historyCount(): Attribute
    {
        return Attribute::get(fn (): int => $this->histories_count ?? $this->histories()->count());
    }

    public function histories(): HasMany
    {
        return $this->hasMany(IngredientHistory::class);
    }

    public function batches(): BelongsToMany
    {
        return $this->belongsToMany(Batch::class, 'batch_ingredient')
            ->using(BatchIngredient::class)
            ->withPivot(['id', 'billed_quantity', 'billed_unit_price'])
            ->withTimestamps();
    }

    private function logStockToHistory(float $addedQuantity, float $unit_price): void
    {
        $this->histories()->create([
            'quantity' => $addedQuantity,
            'unit_price' => $unit_price,
        ]);
    }

    public function useIngredient(float $quantity): void
    {
        $this->current_quantity -= $quantity;
        $this->save();
    }

    public function addStock(float $quantity, float $unit_price): void
    {
        $this->logStockToHistory($quantity, $unit_price);
        $this->current_unit_price = ($this->current_quantity * $this->current_unit_price + $quantity * $unit_price) / ($this->current_quantity + $quantity);
        $this->current_quantity += $quantity;
        $this->save();
    }

    public function undoStock(): void
    {
        $history = $this->histories()->latest()->latest('id')->first();
        if (! $history) {
            return;
        }
        $previousQuantity = $this->current_quantity - $history->quantity;

        if ($previousQuantity != 0) {
            $this->current_unit_price = ($this->current_quantity * $this->current_unit_price - $history->quantity * $history->unit_price) / $previousQuantity;
        }

        $this->current_quantity = $previousQuantity;
        $this->save();
        $history->delete();
    }
}
