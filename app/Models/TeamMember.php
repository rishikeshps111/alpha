<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeamMember extends Model
{
     protected $fillable = [
        'team_id','user_id','order_no','referred_by','status'
    ];
 
    public function user()
    {
        return $this->belongsTo(User::class,'user_id');
    } 

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }
}
