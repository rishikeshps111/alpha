<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUpHr extends Model
{
    protected $fillable = ['follow_up_admin_id', 'user_id', 'passcode'];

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
}
