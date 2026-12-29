<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'type', 'unit', 'stock', 'min_stock', 'cost_per_unit', 'expired_date'])]
class Ingredient extends Model
{
    protected function casts(): array
    {
        return [
            'expired_date' => 'date',
        ];
    }

    public function menus()
    {
        return $this->belongsToMany(Menu::class, 'menu_ingredients')
            ->withPivot('quantity_needed')
            ->withTimestamps();
    }

    public function stockOpnames()
    {
        return $this->hasMany(StockOpname::class);
    }

    public function stockMovements()
    {
    return $this->hasMany(StockMovement::class);
    }
}