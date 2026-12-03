<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialMediaSetting extends Model
{
    protected $table = 'social_media_settings';

    protected $fillable = [
        'facebook_url',
        'instagram_url',
        'threads_url',
        'telegram_url',
    ];
}
