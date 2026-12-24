<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUpHrAssignment extends Model
{
    protected $fillable = ['follow_up_hr_id', 'user_id', 'passcode', 'is_active', 'is_reviewed', 'mark'];

    protected $hidden = ['passcode'];

    protected function casts(): array
    {
        return ['passcode' => 'encrypted', 'is_active' => 'boolean', 'is_reviewed' => 'boolean', 'mark' => 'integer'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function hr()
    {
        return $this->belongsTo(FollowUpHr::class, 'follow_up_hr_id');
    }

    public function enrollment()
    {
        return $this->hasOne(FollowUpProgramEnrollment::class);
    }

    public function latestMark(): ?int
    {
        return $this->mark;
    }
}
