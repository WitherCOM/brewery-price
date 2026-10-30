<?php

namespace App\Models;

use App\Enum\Bottle\Icon;
use Database\Factories\BottleFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Bottle extends Model
{
    /** @use HasFactory<BottleFactory> */
    use HasFactory, HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'volume',
        'icon',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'volume' => 'float',
            'icon' => Icon::class,
        ];
    }

    public function batches(): BelongsToMany
    {
        return $this->belongsToMany(Batch::class, 'batch_bottle')
            ->using(BatchBottle::class)
            ->withPivot(['id', 'filled_quantity', 'used_quantity'])
            ->withTimestamps();
    }
}
