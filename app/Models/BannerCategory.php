<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BannerCategory extends Model
{
    use HasFactory;

    public const SLUG_WELCOME = 'welcome';
    public const SLUG_CONSISTENCY = 'consistency';
    public const SLUG_INCOME = 'income';
    public const SLUG_MODE_ACHIEVEMENT = 'mode_achievement';
    public const SLUG_LEVEL_ACHIEVEMENT = 'level_achievement';

    protected $fillable = [
        'name',
        'slug',
        'sort_order',
        'requires_monthly_income',
        'requires_achievement_month',
        'status',
    ];

    protected $casts = [
        'requires_monthly_income' => 'boolean',
        'requires_achievement_month' => 'boolean',
    ];

    public function banners(): HasMany
    {
        return $this->hasMany(Banner::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function getDisplayNameAttribute(): string
    {
        return app(\App\Services\BannerOptionNameService::class)->label('category.display', $this->name);
    }
}