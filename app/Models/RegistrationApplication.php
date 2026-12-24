<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationApplication extends Model
{
    protected $fillable = ['name', 'mobile', 'state_id', 'district_id', 'language_id', 'registration_user_group_id', 'whatsapp_shared_at', 'is_marked'];

    protected function casts(): array
    {
        return ['is_marked' => 'boolean'];
    }
    public function guestSession()
    {
        return $this->hasOne(RegistrationGuestSession::class);
    }

    public function state() { return $this->belongsTo(RegistrationState::class, 'state_id'); }
    public function district() { return $this->belongsTo(RegistrationDistrict::class, 'district_id'); }
    public function language() { return $this->belongsTo(RegistrationLanguage::class, 'language_id'); }
    public function userGroup() { return $this->belongsTo(RegistrationUserGroup::class, 'registration_user_group_id'); }
}
