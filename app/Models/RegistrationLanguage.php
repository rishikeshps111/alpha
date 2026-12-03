<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationLanguage extends Model
{
    protected $table = 'registration_languages';
    protected $fillable = ['code', 'name'];
}
