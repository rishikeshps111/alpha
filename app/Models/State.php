<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class State extends Model
{
     protected $fillable = [
        'country_id',
        'name',
        'status',
        'is_default'
    ];

    public function country()
    {
        return $this->belongsTo(Country::class);
    }
}
