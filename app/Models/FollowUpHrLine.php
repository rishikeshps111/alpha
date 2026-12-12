<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUpHrLine extends Model
{
    protected $fillable = ['follow_up_hr_id', 'name', 'name_key', 'status'];

    public function teamPv()
    {
        return $this->hasOne(FollowUpHrTeamPv::class);
    }

    public static function nameKey(string $name): string
    {
        return hash('sha256', mb_strtolower(trim($name)));
    }
}
