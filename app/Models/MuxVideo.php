<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

class MuxVideo extends Model
{
    protected $fillable = [
        'title',
        'description',
        'mux_upload_id',
        'mux_asset_id',
        'mux_playback_id',
        'status',
        'playback_token',
        'token_expires_at',
        'content_id',
        'registration_only',
    ];

    protected $casts = [
        'token_expires_at' => 'datetime',
        'registration_only' => 'boolean',
    ];

    protected static function booted()
    {
        static::saved(function (MuxVideo $video) {
            if ($video->content_id && $video->isReady() && $video->playback_token && $video->token_expires_at) {
                $publicUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                    'mux-videos.public-watch',
                    $video->token_expires_at,
                    ['mux_video' => $video->id]
                );

                $content = $video->content;
                if ($content && $content->link !== $publicUrl) {
                    $content->update(['link' => $publicUrl]);
                }
            }
        });
    }

    public function content()
    {
        return $this->belongsTo(Content::class, 'content_id');
    }

    public function viewers(): HasMany
    {
        return $this->hasMany(MuxVideoViewer::class, 'mux_video_id');
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }

    public function isTokenExpired(): bool
    {
        if (!$this->token_expires_at) {
            return true;
        }
        return $this->token_expires_at->isPast();
    }

    /**
     * The Content API must not reuse a previously stored temporary URL.  A
     * token refresh changes the valid signature, so create the URL from the
     * current token expiry on each API response.
     */
    public function publicWatchUrl(): ?string
    {
        if ($this->registration_only || ! $this->isReady() || ! $this->playback_token || ! $this->token_expires_at || $this->isTokenExpired()) {
            return null;
        }

        return URL::temporarySignedRoute('mux-videos.public-watch', $this->token_expires_at, ['mux_video' => $this->id]);
    }
}
