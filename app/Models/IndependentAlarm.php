<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class IndependentAlarm extends Model
{
    protected $fillable = ['title', 'alarm_time', 'skill_level_ids', 'enabled'];
    protected $casts = ['skill_level_ids' => 'array', 'enabled' => 'boolean'];
    public function scopeForUser($query, User $user)
    {
        return $query->where('enabled', true)->whereJsonContains('skill_level_ids', (int) $user->skill_level_id);
    }
}
