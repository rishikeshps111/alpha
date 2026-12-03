<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SessionAttendanceCheckpoint extends Model {
    protected $fillable=['prime_meeting_id','user_id','occurrence_date','checkpoint_time','percentage','clicked_at'];
    protected $casts=['clicked_at'=>'datetime', 'occurrence_date'=>'date'];

    public function setOccurrenceDateAttribute($value): void
    {
        $this->attributes['occurrence_date'] = $this->asDateTime($value)->toDateString();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function primeMeeting()
    {
        return $this->belongsTo(PrimeMeeting::class);
    }
}
