<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUpHr extends Model
{
    protected $fillable = ['follow_up_admin_id', 'user_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
