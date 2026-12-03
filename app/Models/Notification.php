<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'title',
        'message',
        'from_user',
        'to_user',
        'priority',
        'is_read',
        'created_at', 'user_id', 'session_id', 'event_key', 'event_at', 'delivered_at'
    ];

    protected $casts = [
        'event_at' => 'datetime',
        'delivered_at' => 'datetime',
        'is_read' => 'boolean',
    ];

     public function role()
    {
        return $this->belongsTo(Role::class,'to_user');
    }

}
