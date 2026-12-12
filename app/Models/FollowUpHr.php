<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class FollowUpHr extends Authenticatable
{
    protected $fillable = ['follow_up_admin_id', 'user_id', 'passcode', 'super_group_link', 'grade_group_link', 'pr_group_link', 'prime_meeting_link'];

    protected $hidden = ['passcode', 'passcode_hash'];

    protected static function booted(): void
    {
        static::saving(function (self $hr): void {
            if ($hr->isDirty('passcode')) {
                $hr->passcode_hash = self::passcodeHash($hr->passcode);
            }
        });
    }

    public static function passcodeHash(string $passcode): string
    {
        return hash_hmac('sha256', $passcode, 'follow-up-hr-passcode:'.config('app.key'));
    }

    protected function casts(): array
    {
        return ['passcode' => 'encrypted'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function followUpAdmin()
    {
        return $this->belongsTo(FollowUpAdmin::class);
    }

    public function assignments()
    {
        return $this->hasMany(FollowUpHrAssignment::class);
    }
}
