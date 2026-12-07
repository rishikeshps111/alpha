<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class FollowUpAdmin extends Authenticatable
{
    protected $fillable = ['user_id', 'passcode'];

    protected $hidden = ['passcode_hash'];

    protected static function booted(): void
    {
        static::saving(function (self $admin): void {
            if ($admin->isDirty('passcode')) {
                $admin->passcode_hash = self::passcodeHash($admin->passcode);
            }
        });
    }

    public static function passcodeHash(string $passcode): string
    {
        return hash_hmac('sha256', $passcode, 'follow-up-admin-passcode:'.config('app.key'));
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
