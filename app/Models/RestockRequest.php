<?php

namespace App\Models;

use App\Models\Concerns\TidakBisaDihapus;
use Illuminate\Database\Eloquent\Model;

class RestockRequest extends Model
{
    use TidakBisaDihapus;

    protected $guarded = [];
    protected $casts = ['reviewed_at' => 'datetime'];

    public function ingredient() { return $this->belongsTo(Ingredient::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
}
