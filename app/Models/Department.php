<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $fillable = ['name', 'name_ar', 'name_en', 'icon'];

    public function specialties()
    {
        return $this->hasMany(Specialty::class);
    }

    public function providers()
    {
        return $this->hasMany(Provider::class);
    }
}
