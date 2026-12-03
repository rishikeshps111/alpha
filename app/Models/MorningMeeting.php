<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MorningMeeting extends Model
{
    use HasFactory;

    protected $table = 'morning_meetings';

    protected $fillable = [
        'user_id',
        'meeting_link',
        'meeting_time',
        'created_by',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeGeneral($query)
    {
        return $query->whereNull('user_id');
    }

    public function scopeUserSpecific($query)
    {
        return $query->whereNotNull('user_id');
    }
}
