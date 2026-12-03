<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionAttendanceSync extends Model
{
    protected $fillable = [
        'session_id',
        'occurrence_date',
        'status',
        'imported_events',
        'synced_at',
        'last_error',
    ];

    protected $casts = [
        'occurrence_date' => 'date',
        'synced_at' => 'datetime',
    ];

    public function session()
    {
        return $this->belongsTo(SessionSchedule::class, 'session_id');
    }
}