<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SessionTitle extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'status',
    ];

    public function supplementAlarms()
    {
        return $this->hasMany(SupplementAlarm::class, 'session_title_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }
}