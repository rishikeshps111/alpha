<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyLevelAttempt extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['questions' => 'array', 'answers' => 'array', 'score' => 'integer', 'passing_mark' => 'integer', 'passed' => 'boolean', 'level_number' => 'integer'];

    protected $hidden = ['questions'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
