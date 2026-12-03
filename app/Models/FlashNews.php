<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlashNews extends Model
{
    use HasFactory;

    protected $table = 'flash_news';

    protected $fillable = [
        'news_text',
    ];
}
