<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class City extends Model
{
    protected $fillable = [
        'country_id',
        'state_id',
        'name',
        'image',
        'status',
        'is_default','featured'
    ];

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function jobs()
    {
        $today = Carbon::today();
        return $this->hasMany(Job::class, 'city')->where('status','Active')
                ->whereDate('expiry_date', '>=', $today);
    }



}
