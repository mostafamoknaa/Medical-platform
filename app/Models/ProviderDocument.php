<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProviderDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'document_type',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'verification_status',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'uploaded_at',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    /**
     * Get the provider that owns the document
     */
    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }

    /**
     * Get the admin who verified the document
     */
    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Get the full URL of the document
     */
    public function getFileUrlAttribute()
    {
        return Storage::url($this->file_path);
    }
}
