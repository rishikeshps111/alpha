<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class AnnouncementNotice extends Model
{
    use SoftDeletes;
    protected $fillable = ['title', 'short_description', 'display_datetime', 'delivery_weekdays', 'delivery_time', 'is_active', 'revision'];
    protected $casts = ['is_active' => 'boolean', 'delivery_weekdays' => 'array'];
}
