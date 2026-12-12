<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUpProgramEnrollment extends Model
{
    protected $fillable = ['follow_up_hr_assignment_id'];

    public function assignment()
    {
        return $this->belongsTo(FollowUpHrAssignment::class, 'follow_up_hr_assignment_id');
    }

    public function completions()
    {
        return $this->hasMany(FollowUpProgramCompletion::class);
    }
}
