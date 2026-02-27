<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Provider extends Model
{
    protected $fillable = [
        'user_id',
        'provider_type',
        'department_id',
        'specialty_id',
        'license_number',
        'bio',
        'verification_status',
        'wallet_balance',
        'id_document',
        'license_document',
        'insurance_document',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function specialty()
    {
        return $this->belongsTo(Specialty::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function schedules()
    {
        return $this->hasMany(ProviderSchedule::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function averageRating()
    {
        return $this->reviews()->avg('rating') ?: 0;
    }
}
