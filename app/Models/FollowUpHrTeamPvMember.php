<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUpHrTeamPvMember extends Model
{
    protected $fillable = ['user_id', 'pv', 'start_date', 'end_date'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function teamPv()
    {
        return $this->belongsTo(FollowUpHrTeamPv::class, 'follow_up_hr_team_pv_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
