<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Line extends Model
{
     protected $fillable = [
        'line_name',
        'description'
    ];
}
