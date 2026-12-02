<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'unit', 'stock', 'min_stock', 'cost_per_unit'])]
class Ingredient extends Model
{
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
}