<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class BatchIngredient extends Pivot
{
    use HasUuids;

    protected $table = 'batch_ingredient';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ingredient_id',
        'batch_id',
        'billed_quantity',
        'billed_unit_price',
        'brewfather_ingredient_refs',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'billed_quantity' => 'float',
            'billed_unit_price' => 'float',
            'brewfather_ingredient_refs' => 'array',
        ];
    }

    /**
     * Revert the stock effect of this batch ingredient when it is removed.
     */
    protected static function booted(): void
    {
        static::deleting(function (BatchIngredient $batchIngredient) {
            $ingredient = $batchIngredient->ingredient;

            $restoredQuantity = $ingredient->current_quantity + $batchIngredient->billed_quantity;

            if ($restoredQuantity != 0) {
                $ingredient->current_unit_price = ($ingredient->current_quantity * $ingredient->current_unit_price
                    + $batchIngredient->billed_quantity * $batchIngredient->billed_unit_price) / $restoredQuantity;
            }

            $ingredient->current_quantity = $restoredQuantity;
            $ingredient->save();
        });
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }
}
