<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUpPasscode extends Model
{
    protected $fillable = ['key', 'passcode'];

    protected function casts(): array
    {
        return ['passcode' => 'encrypted'];
    }
}
