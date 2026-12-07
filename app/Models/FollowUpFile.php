<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUpFile extends Model
{
    protected $fillable = ['title', 'file_date', 'file_path', 'original_filename', 'mime_type'];

    protected function casts(): array
    {
        return ['file_date' => 'date'];
    }
}
