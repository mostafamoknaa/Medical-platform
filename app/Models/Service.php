<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = ['specialty_id', 'name', 'base_price', 'description'];

    public function specialty()
    {
        return $this->belongsTo(Specialty::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
