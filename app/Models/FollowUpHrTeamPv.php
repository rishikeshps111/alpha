<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUpHrTeamPv extends Model
{
    protected $fillable = ['follow_up_hr_id', 'follow_up_hr_line_id', 'start_date', 'end_date'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function line()
    {
        return $this->belongsTo(FollowUpHrLine::class, 'follow_up_hr_line_id');
    }

    public function members()
    {
        return $this->hasMany(FollowUpHrTeamPvMember::class);
    }
}
