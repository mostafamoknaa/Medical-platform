<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'provider_id',
        'service_id',
        'family_member_id',
        'status',
        'scheduled_at',
        'address',
        'latitude',
        'longitude',
        'notes',
        'requested_supplies',
        'payment_method',
        'payment_status',
        'medical_notes',
        'prescriptions',
        'digital_signature',
        'completed_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'requested_supplies' => 'array',
        'prescriptions' => 'array',
        'completed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function familyMember()
    {
        return $this->belongsTo(FamilyMember::class);
    }

    public function attachments()
    {
        return $this->hasMany(OrderAttachment::class);
    }
}
