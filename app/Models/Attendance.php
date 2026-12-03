<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\AttendanceStatusCalculator;

class Attendance extends Model
{
     protected $fillable = [
        'user_id',
        'role',
        'date',
        'session',
        'start_time',
        'end_time',
        'status',
        'remarks',
        'created_by',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function roles()
    {
        return $this->belongsTo(Role::class,'role');
    }

     public function sessions()
    {
        return $this->belongsTo(SessionSchedule::class,'session');
    }

    public function attendanceLogs()
    {
        return $this->hasMany(SessionAttendanceLog::class, 'attendance_id')->orderBy('occurred_at');
    }

    public function getComputedStatusAttribute(): string
    {
        return AttendanceStatusCalculator::forAttendance($this)['status'];
    }

    public function getAttendedMinutesAttribute(): int
    {
        return AttendanceStatusCalculator::forAttendance($this)['attended_minutes'];
    }
}
