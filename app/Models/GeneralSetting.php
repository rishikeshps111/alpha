<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeneralSetting extends Model
{
     protected $fillable = [
        'app_name',
        'logo',
        'mobile_logo', 'favicon',
        'timezone',
        'language',
        'notification', 'zoom_meeting_link', 'prime_meeting_visible', 'user_prime_meetings_visible', 'morning_meetings_visible'
    ];
    protected $casts = ['zoom_meeting_link' => 'boolean', 'prime_meeting_visible' => 'boolean', 'user_prime_meetings_visible' => 'boolean', 'morning_meetings_visible' => 'boolean'];
}
