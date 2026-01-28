<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class BookingAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'uploaded_by',
        'attachment_type',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'description',
        'uploaded_at',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
    ];

    /**
     * Get the booking that owns the attachment
     */
    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Get the full URL of the attachment
     */
    public function getFileUrlAttribute()
    {
        return Storage::url($this->file_path);
    }
}
