<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FamilyMember extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'relationship',
        'birth_date',
        'gender',
        'medical_history',
        'id_number',
        'id_expiry_date',
        'insurance_company',
        'insurance_policy_number',
        'insurance_expiry_date',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'id_expiry_date' => 'date',
        'insurance_expiry_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
