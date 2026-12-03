<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkVideo extends Model
{
     protected $fillable = [
        'name',
        'status',
        'type_id','link'
    ];
}
