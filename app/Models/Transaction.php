<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'invoice_code',
    'user_id',
    'cash_shift_id',
    'cashier_name',
    'outlet_name',
    'channel_id',
    'payment_method_id',
    'total_amount',
    'total_hpp',
    'status',
    'notes',
    'payment_status',
    'snap_token',
    'midtrans_transaction_id',
    'payment_type',
    'paid_at',
    'payment_proof',
])]
class Transaction extends Model
{
    use \App\Models\Concerns\TidakBisaDihapus;

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function cashShift()
    {
        return $this->belongsTo(CashShift::class);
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
    protected function casts(): array
    {
        return [
        'paid_at' => 'datetime',
    ];
}
}
