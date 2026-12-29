<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'type', 'unit', 'stock', 'min_stock', 'cost_per_unit', 'expired_date', 'approval_status', 'requested_by', 'reviewed_by', 'reviewed_at', 'reject_reason'])]
class Ingredient extends Model
{
    // Bahan yang belum disetujui owner tidak muncul di resep, opname, restock, maupun laporan.
    protected static function booted(): void
    {
        static::addGlobalScope('disetujui', fn ($q) => $q->where('ingredients.approval_status', 'disetujui'));
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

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