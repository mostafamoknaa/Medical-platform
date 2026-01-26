<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminNotification extends Model
{
    protected $fillable = ['title', 'message', 'target', 'status', 'scheduled_at', 'sent_at', 'is_seen'];
}
