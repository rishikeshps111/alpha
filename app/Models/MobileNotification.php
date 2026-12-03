<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MobileNotification extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['data' => 'array', 'event_at' => 'datetime', 'read_at' => 'datetime'];
}
