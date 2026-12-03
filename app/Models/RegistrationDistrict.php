<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationDistrict extends Model
{
    protected $table = 'registration_districts';
    protected $fillable = ['state_id', 'name'];
    public function state() { return $this->belongsTo(RegistrationState::class, 'state_id'); }
}
