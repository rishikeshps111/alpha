<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Admin extends Authenticatable
{
     use Notifiable;

    public const PRIMARY_ADMIN_EMAIL = 'admin@gmail.com';

    protected $fillable = [
        'name',
        'email',
        'password','show_password','role_id','phone','profile_image','is_protected'
    ];

    protected $casts = [
        'is_protected' => 'boolean',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

     public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function isProtected(): bool
    {
        return (bool) $this->is_protected
            || (int) $this->id === 1
            || $this->email === self::PRIMARY_ADMIN_EMAIL;
    }
    
    public function hasPermission($slug)
{
    if (!$this) return false; // User object is null

    if (!$this->role) return false; // User has no role assigned

    return $this->role->permissions->pluck('slug')->contains($slug);
}
    
}
