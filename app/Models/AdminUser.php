<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminUser extends Model
{
    protected $fillable = ['name', 'email', 'password', 'role_id'];

    protected $hidden = ['password'];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }
    
      public function hasPermission($slug)
    {
        if(!$this->role) {
            return false;
        }

        return $this->role->permissions->pluck('slug')->contains($slug);
    }
}
