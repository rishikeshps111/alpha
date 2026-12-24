<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationShareLink extends Model
{
    protected $fillable = ['token_hash', 'token', 'registration_user_group_id', 'start_date', 'end_date', 'created_by'];

    protected $hidden = ['token', 'token_hash'];

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function userGroup()
    {
        return $this->belongsTo(RegistrationUserGroup::class, 'registration_user_group_id');
    }
}
