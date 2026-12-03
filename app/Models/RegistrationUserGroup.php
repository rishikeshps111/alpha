<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationUserGroup extends Model
{
    protected $fillable = [
        'name',
        'sort_order',
    ];
}
