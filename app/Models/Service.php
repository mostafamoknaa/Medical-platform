<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'specialty_id',
        'name_ar',
        'name_en',
        'service_type_ar',
        'service_type_en',
        'description_ar',
        'description_en',
        'base_price',
        'duration',
        'notes',
        'includes',
        'icon'
    ];

    protected $casts = [
        'notes' => 'array',
        'includes' => 'array',
    ];

    public function specialty()
    {
        return $this->belongsTo(Specialty::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
