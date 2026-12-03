<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LuckyDrawParticipant extends Model
{
    protected $fillable = ['schedule_id', 'user_id', 'file_path', 'original_filename', 'status', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function schedule()
    {
        return $this->belongsTo(LuckyDrawSchedule::class, 'schedule_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
