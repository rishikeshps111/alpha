<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
     protected $fillable = [
        'logo',
        'favicon',
        'site_title',
        'phone_no',
        'email_id',
        'address',
        'map_location',
        'facebook',
        'twitter',
        'instagram',
        'linkedin','latitude' ,
            'longitude' ,'seo_title','seo_keywords','seo_description'
    ];
}
