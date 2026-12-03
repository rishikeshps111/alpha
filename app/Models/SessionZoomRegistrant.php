<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionZoomRegistrant extends Model
{
    protected $fillable = [
        'session_id',
        'user_id',
        'email',
        'zoom_registrant_id',
        'join_url',
    ];

    public function session()
    {
        return $this->belongsTo(SessionSchedule::class, 'session_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}