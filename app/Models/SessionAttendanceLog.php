<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionAttendanceLog extends Model
{
    protected $fillable = [
        'session_id',
        'user_id',
        'attendance_id',
        'event_type',
        'source',
        'event_hash',
        'zoom_registrant_id',
        'occurred_at',
        'join_url',
        'raw_payload',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'raw_payload' => 'array',
    ];

    public function session()
    {
        return $this->belongsTo(SessionSchedule::class, 'session_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function attendance()
    {
        return $this->belongsTo(Attendance::class);
    }
}