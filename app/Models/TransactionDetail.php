<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'transaction_id',
    'menu_id',
    'qty',
    'unit_price',
    'unit_hpp',
    'subtotal',
])]
class TransactionDetail extends Model
{
    use \App\Models\Concerns\TidakBisaDihapus;

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}