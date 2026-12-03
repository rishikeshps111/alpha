<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public const PRIMARY_ROLE_ID = 1;
    public const PRIMARY_ROLE_NAME = 'Admin';

    protected $fillable = ['name', 'designation_id', 'is_star_above', 'level', 'target_users', 'access', 'is_protected'];

    protected $casts = [
        'is_star_above' => 'boolean',
        'is_protected' => 'boolean',
    ];

    public function adminUsers()
    {
        return $this->hasMany(AdminUser::class);
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class, 'designation_id');
    }
    
    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function isProtected(): bool
    {
        return (bool) $this->is_protected
            || (int) $this->id === self::PRIMARY_ROLE_ID
            || $this->name === self::PRIMARY_ROLE_NAME;
    }
}
