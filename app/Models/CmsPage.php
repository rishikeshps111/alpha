<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CmsPage extends Model
{
     use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'seo_title',
        'seo_keywords',
        'seo_description'
    ];
}
