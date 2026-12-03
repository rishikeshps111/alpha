<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationState extends Model
{
    protected $table = 'registration_states';
    protected $fillable = ['name'];
    public function districts() { return $this->hasMany(RegistrationDistrict::class, 'state_id'); }
}
