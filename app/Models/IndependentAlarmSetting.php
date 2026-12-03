<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IndependentAlarmSetting extends Model
{
    protected $fillable = ['enabled', 'alarm_time', 'title'];

    protected $casts = ['enabled' => 'boolean'];
}
