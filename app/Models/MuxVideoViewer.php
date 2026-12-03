<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MuxVideoViewer extends Model
{
    protected $fillable = [
        'mux_video_id',
        'viewer_name',
        'viewed_at',
    ];

    protected $casts = [
        'viewed_at' => 'datetime',
    ];

    public function video(): BelongsTo
    {
        return $this->belongsTo(MuxVideo::class, 'mux_video_id');
    }
}
