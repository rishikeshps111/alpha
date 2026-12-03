<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyLevel extends Model
{
    protected $fillable = ['passing_mark', 'questions', 'is_active'];

    protected $casts = ['number' => 'integer', 'passing_mark' => 'integer', 'questions' => 'array', 'is_active' => 'boolean'];

    protected $hidden = ['questions'];
}
