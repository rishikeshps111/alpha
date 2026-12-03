<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LuckyDrawGame extends Model
{
    protected $fillable = ['name', 'is_enabled'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }

    public function schedules()
    {
        return $this->hasMany(LuckyDrawSchedule::class, 'game_id');
    }
}
