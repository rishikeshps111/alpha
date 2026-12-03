<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GridMessage extends Model
{
    use HasFactory;

    protected $table = 'grid_messages';

    protected $fillable = [
        'user_id',
        'row',
        'col',
        'message',
        'was_recycled',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
