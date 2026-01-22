<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProviderSchedule extends Model
{
    protected $fillable = ['provider_id', 'day', 'start_time', 'end_time'];

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }
}
