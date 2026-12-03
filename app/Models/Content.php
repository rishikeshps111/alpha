<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Content extends Model
{
     protected $fillable = [
        'title',
        'type',
        'category',
        'video_url',
        'file',
        'link',
          'passcode',
        'description',
        'assign_role','video_type','video_file'
    ];

    protected $casts = [
        'assign_role' => 'array'
    ];

    public function scopeMobileDisplayOrder(Builder $query): Builder
    {
        return $query->orderByRaw('CASE WHEN video_display_position IS NULL THEN 1 ELSE 0 END')
            ->orderBy('video_display_position')->latest()->orderByDesc('id');
    }

    public function muxVideo(): HasOne
    {
        return $this->hasOne(MuxVideo::class, 'content_id');
    }

}
