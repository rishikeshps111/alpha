<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SessionSchedule extends Model
{
    use HasFactory;

    protected $table = 'sessions_schedule';

    protected $fillable = [
        'session_name',
        'session_type',
        'to_time','from_time','day','min_attendance_minutes',
        'zoom_link','zoom_meeting_id','zoom_start_url','zoom_join_url',
        'status','remarks','selected_user_ids','created_by'
    ];
    
    protected $casts = [
        'day' => 'array',
        'selected_user_ids' => 'array',
    ];

    public function zoomRegistrants()
    {
        return $this->hasMany(SessionZoomRegistrant::class, 'session_id');
    }

    public function attendanceLogs()
    {
        return $this->hasMany(SessionAttendanceLog::class, 'session_id');
    }

    public function attendanceSyncs()
    {
        return $this->hasMany(SessionAttendanceSync::class, 'session_id');
    }

    public function isTrainingSession(): bool
    {
        return $this->session_type !== 'discussion';
    }

    public function isDiscussionSession(): bool
    {
        return $this->session_type === 'discussion';
    }
}
