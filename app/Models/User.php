<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const PRIMARY_USER_ID = 1;
    public const PRIMARY_USER_EMAIL = 'admin@gmail.com';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'show_password',       
        'phone',
        'mobile_no',
        'address',
        'status',
        'distributor_id',
        'whatsapp_no',
        'user_color',
        'is_protected',
        'role',
        'level_id','skill_level_id','star_level_id','upline_id','line_id','director_id','sponsor_id','api_token','profile_image','jump_in','emoji_id'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_protected' => 'boolean',
            'password' => 'hashed',
        ];
    }

   
      public function countries()
    {
        return $this->belongsTo(Country::class,'country');
    }

     public function states()
    {
        return $this->belongsTo(State::class,'state');
    }

     public function cities()
    {
        return $this->belongsTo(City::class,'city');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'user_id');
    }
    
      public function roles()
    {
        return $this->belongsTo(Role::class,'role');
    }
    
      public function level()
    {
        return $this->belongsTo(Role::class,'level_id');
    }
    
      public function line()
    {
        return $this->belongsTo(Line::class,'line_id');
    }
    
      public function upline()
    {
        return $this->belongsTo(User::class,'upline_id');
    }
    
     public function director()
    {
        return $this->belongsTo(User::class,'director_id');
    }

    public function starAbove()
    {
        return $this->belongsTo(User::class, 'star_level_id');
    }

    public function sponsor()
    {
        return $this->belongsTo(User::class, 'sponsor_id');
    }

    public function emoji()
    {
        return $this->belongsTo(Emoji::class, 'emoji_id');
    }

    public function skillLevel()
    {
        return $this->belongsTo(SkillLevel::class, 'skill_level_id');
    }

    public function isProtected(): bool
    {
        return (bool) $this->is_protected
            || (int) $this->id === self::PRIMARY_USER_ID
            || $this->email === self::PRIMARY_USER_EMAIL;
    }
    

}
