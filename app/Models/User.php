<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'id_number',
        'id_expiry_date',
        'identity_number',
        'identity_expiry_date',
        'birth_date',
        'gender',
        'insurance_company',
        'insurance_policy_number',
        'insurance_expiry_date',
        'medical_history',
        'address',
        'city',
        'neighborhood',
        'street',
        'building_no',
        'latitude',
        'longitude',
        'phone_verified_at',
        'fcm_token',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'id_expiry_date' => 'date',
            'identity_expiry_date' => 'date',
            'birth_date' => 'date',
            'insurance_expiry_date' => 'date',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
        ];
    }

    public function provider()
    {
        return $this->hasOne(Provider::class);
    }

    public function familyMembers()
    {
        return $this->hasMany(FamilyMember::class);
    }

    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function consultations()
    {
        return $this->hasMany(Consultation::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function isAdminOrStaff()
    {
        return in_array($this->role, ['admin', 'employee', 'accountant']);
    }
}
