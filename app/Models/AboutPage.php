<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AboutPage extends Model
{
    protected $fillable = [
        'banner_title','banner_image',
        'about_title','about_description',
        'about_image',
        'who_we_are','vision','mission',
        'core_values','services','industries','why_choose',
        'commitment','commitment_image','seo_title','seo_keywords','seo_description'
    ];

    protected $casts = [
        'core_values' => 'array',
        'services' => 'array',
        'industries' => 'array',
        'why_choose' => 'array',
    ];
}
