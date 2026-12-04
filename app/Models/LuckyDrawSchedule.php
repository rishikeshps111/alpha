<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LuckyDrawSchedule extends Model
{
    protected $fillable = ['game_id', 'draw_date', 'draw_time', 'spin_speed_degrees_per_second'];

    protected function casts(): array
    {
        return ['draw_date' => 'date', 'wheel_segments' => 'array', 'finalized_at' => 'datetime', 'spin_speed_degrees_per_second' => 'decimal:2'];
    }

    public function game()
    {
        return $this->belongsTo(LuckyDrawGame::class, 'game_id');
    }

    public function participants()
    {
        return $this->hasMany(LuckyDrawParticipant::class, 'schedule_id');
    }

    public function winner()
    {
        return $this->belongsTo(LuckyDrawParticipant::class, 'winner_participant_id');
    }

    public function scheduledAt(): \Carbon\CarbonImmutable
    {
        return \Carbon\CarbonImmutable::parse($this->draw_date->format('Y-m-d').' '.$this->draw_time, 'Asia/Kolkata');
    }
}
