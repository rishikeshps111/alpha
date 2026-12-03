<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FooterSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'logo',
        'about_text',
        'address',
        'email',
        'phone',
    ];
    
    
    public function categories()
    {
        return $this->belongsToMany(FunctionalArea::class, 'footer_categories', 'footer_id', 'category_id');
    }
}