<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpLine extends Model
{
    protected $table="uplines";
     protected $fillable = [
        'name',
        'description'
    ];
}
