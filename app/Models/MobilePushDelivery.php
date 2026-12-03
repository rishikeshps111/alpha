<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MobilePushDelivery extends Model
{
    protected $guarded=['id'];
    protected $casts=['user_id'=>'integer','device_id'=>'integer','source_id'=>'integer','attempts'=>'integer','expires_at'=>'immutable_datetime','next_attempt_at'=>'immutable_datetime','processing_at'=>'immutable_datetime','sent_at'=>'immutable_datetime'];
}
