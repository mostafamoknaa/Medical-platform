<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderAttachment extends Model
{
    protected $fillable = ['order_id', 'file_path', 'file_type', 'attachment_name', 'attachment_type'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
