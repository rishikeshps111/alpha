<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Emoji extends Model
{
    use HasFactory;

    protected $table = 'emojis';

    protected $fillable = [
        'emoji',
    ];

    public function userEmojis()
    {
        return $this->hasMany(UserEmoji::class, 'emoji_id');
    }
}
