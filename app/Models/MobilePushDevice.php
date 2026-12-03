<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MobilePushDevice extends Model
{
    protected $guarded=['id'];
    protected $hidden=['fcm_token','token_hash'];
    protected $casts=['user_id'=>'integer','fcm_token'=>'encrypted','enabled'=>'boolean','supports_alarm_actions'=>'boolean','registered_at'=>'immutable_datetime'];
}
