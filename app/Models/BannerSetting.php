<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BannerSetting extends Model
{
     protected $fillable = [
        'banner_image',
        'title',
        'sub_title'
    ];
}
