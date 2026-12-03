<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZoomSetting extends Model
{
     protected $fillable = [
        'zoom_api_key',
        'zoom_secret'
    ];
}
