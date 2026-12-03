<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationGuestSession extends Model
{
    use HasUuids;

    protected $fillable = [
        'registration_application_id', 'request_key_hash', 'fingerprint', 'token_hash', 'token',
        'expires_at', 'revoked_at', 'wfa_owner_id', 'wfa_owner_name', 'wfa_grant_token',
        'access_expires_at', 'unlocked_at', 'documents_submitted_at',
    ];
    protected $hidden = ['request_key_hash', 'fingerprint', 'token_hash', 'token', 'wfa_grant_token'];
    protected $casts = [
        'token' => 'encrypted',
        'wfa_grant_token' => 'encrypted',
        'expires_at' => 'immutable_datetime',
        'revoked_at' => 'immutable_datetime',
        'access_expires_at' => 'immutable_datetime',
        'unlocked_at' => 'immutable_datetime',
        'documents_submitted_at' => 'immutable_datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(RegistrationApplication::class, 'registration_application_id');
    }

    public function usable(): bool
    {
        return !$this->revoked_at && $this->expires_at->gt(now());
    }
}
