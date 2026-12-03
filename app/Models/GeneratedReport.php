<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class GeneratedReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_title',
        'row_count',
        'column_count',
        'cell_data',
        'recipient_user_ids',
        'send_to_all',
    ];

    protected $casts = [
        'cell_data' => 'array',
        'recipient_user_ids' => 'array',
        'send_to_all' => 'boolean',
    ];

    public function recipients()
    {
        return User::whereIn('id', $this->recipient_user_ids ?? [])->get();
    }

    public function userFiles()
    {
        return $this->hasMany(GeneratedReportUserFile::class, 'generated_report_id');
    }

    public function scopeVisibleToUser(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $builder) use ($user) {
            $builder->where('send_to_all', true)
                ->orWhereJsonContains('recipient_user_ids', $user->id);
        });
    }
}