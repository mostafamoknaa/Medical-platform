<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityLog extends Model
{
    protected $fillable = [
        'user_id',
        'user_name',
        'action',
        'ip_address',
        'status',
        'details'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
