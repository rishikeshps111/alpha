<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationVideoSetting extends Model
{
    public $timestamps = false;
    protected $fillable = ['mux_video_id'];

    public function video(): BelongsTo
    {
        return $this->belongsTo(MuxVideo::class, 'mux_video_id');
    }
}
