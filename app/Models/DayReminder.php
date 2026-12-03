<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DayReminder extends Model
{
    protected $fillable = [
        'day_of_week',
        'image',
    ];
}
