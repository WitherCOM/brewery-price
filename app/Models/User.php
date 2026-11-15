<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'brewfather_user_id', 'brewfather_api_key', 'profit'])]
#[Hidden(['password', 'remember_token', 'brewfather_api_key'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'brewfather_api_key' => 'encrypted',
            'profit' => 'float',
        ];
    }

    /**
     * Add the user's profit percentage on top of a cost price.
     */
    public function applyProfit(float $price): float
    {
        return $price * (1 + $this->profit / 100);
    }
}
