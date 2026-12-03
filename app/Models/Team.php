<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
     protected $fillable = [
        'team_code','team_title','team_owner','team_director',
        'creation_date','status','team_highlights','created_by'
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'team_owner');
    }

    public function director()
    {
        return $this->belongsTo(User::class, 'team_director');
    }

    public function members()
    {
        return $this->hasMany(TeamMember::class);
    }
}
