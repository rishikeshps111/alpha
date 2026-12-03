<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrimeMeeting extends Model
{
    use HasFactory;

    protected $table = 'prime_meetings';

    protected $fillable = [
        'user_id',
        'zoom_link',
        'meeting_time',
        'animation_start_time',
        'is_general',
        'status',
        'attendance_checkpoint_times',
    ];

    protected $casts = [
        'is_general' => 'boolean',
        'status' => 'boolean',
        'attendance_checkpoint_times' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function getGeneral()
    {
        return self::where('is_general', true)->first();
    }

    public static function getUserMeetings()
    {
        return self::where('is_general', false)->with('user')->orderBy('created_at', 'desc');
    }
}
