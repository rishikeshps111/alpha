<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneratedReportUserFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'generated_report_id',
        'user_id',
        'file_path',
        'original_name',
    ];

    public function report()
    {
        return $this->belongsTo(GeneratedReport::class, 'generated_report_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}