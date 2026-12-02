<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'opname_date',
    'user_id',
    'ingredient_id',
    'system_stock',
    'physical_stock',
    'difference',
    'note',
])]
class StockOpname extends Model
{
    protected function casts(): array
    {
        return [
            'opname_date' => 'date',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }
}