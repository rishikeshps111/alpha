<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionSetting extends Model
{
    protected $fillable = [
        'session_time',
        'reminder_before',
        'reminder_after',
        'attendance_rule','reminder_after2',
        'crown_attendance_open_time',
    ];
}
