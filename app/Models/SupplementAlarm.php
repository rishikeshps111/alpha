<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplementAlarm extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_title',
        'session_title_id',
        'user_id',
        'created_by_admin_user_id',
        'session_time',
        'description',
        'status',
    ];

    public function sessionTitle()
    {
        return $this->belongsTo(SessionTitle::class, 'session_title_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function createdByAdmin()
    {
        return $this->belongsTo(AdminUser::class, 'created_by_admin_user_id');
    }

    public function getResolvedSessionTitleAttribute(): ?string
    {
        return $this->sessionTitle?->name ?? $this->session_title;
    }
}