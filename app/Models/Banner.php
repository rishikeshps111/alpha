<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Banner extends Model
{
    use HasFactory;

    public const STATUSES = [
        'approved',
        'inactive',
    ];

    protected $fillable = [
        'user_id',
        'banner_category_id',
        'user_name',
        'team_leader_name',
        'dm_name',
        'user_phone',
        'distributor_id',
        'category',
        'selected_system',
        'template_name',
        'monthly_income',
        'achievement_month',
        'source_photo',
        'source_photo_2',
        'generated_banner',
        'status',
        'posted_at',
    ];

    protected $casts = [
        'monthly_income' => 'decimal:2',
        'posted_at' => 'datetime',
    ];

    public function bannerCategory(): BelongsTo
    {
        return $this->belongsTo(BannerCategory::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function likes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BannerLike::class);
    }
}