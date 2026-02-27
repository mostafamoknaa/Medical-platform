<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayoutRequest extends Model
{
    protected $fillable = ['provider_id', 'amount', 'status', 'admin_notes'];

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }
}
