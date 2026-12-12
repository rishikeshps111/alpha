<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUpProgramCompletion extends Model
{
    protected $fillable = ['day', 'share_token'];

    public function enrollment()
    {
        return $this->belongsTo(FollowUpProgramEnrollment::class, 'follow_up_program_enrollment_id');
    }
}
