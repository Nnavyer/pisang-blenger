<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'invoice_code',
    'user_id',
    'cashier_name',
    'outlet_name',
    'channel_id',
    'payment_method_id',
    'total_amount',
    'total_hpp',
    'status',
    'notes',
])]
class Transaction extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function channel()
    {
        return $this->belongsTo(Channel::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function details()
    {
        return $this->hasMany(TransactionDetail::class);
    }
}