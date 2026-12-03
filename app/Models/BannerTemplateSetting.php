<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BannerTemplateSetting extends Model
{
    use HasFactory;

    protected $table = 'banner_template_settings';

    protected $fillable = [
        'category',
        'selected_system',
        'selected_template',
        'selected_mode',
        'selected_level',
        'template_file',
        'status',
        'created_by',
        'updated_by',
    ];
}
