<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'category', 'price', 'is_available'])]
class Menu extends Model
{
    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
        ];
    }

    public function ingredients()
    {
        return $this->belongsToMany(Ingredient::class, 'menu_ingredients')
            ->withPivot('quantity_needed')
            ->withTimestamps();
    }

    public function transactionDetails()
    {
        return $this->hasMany(TransactionDetail::class);
    }

    // Menghitung total HPP 1 porsi menu secara otomatis berdasarkan resep
    public function getHppAttribute(): float
    {
        return (float) $this->ingredients->sum(function ($ingredient) {
            return $ingredient->pivot->quantity_needed * $ingredient->cost_per_unit;
        });
    }
}