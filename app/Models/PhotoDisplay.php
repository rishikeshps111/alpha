<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PhotoDisplay extends Model
{
    use HasFactory;

    public const TYPE_DISPLAY_1 = 'display_1';
    public const TYPE_DISPLAY_2 = 'display_2';

    public const LIST_HEADING_DISPLAY_1 = 'Photo Display 1';
    public const LIST_HEADING_DISPLAY_2 = 'Photo Display 2';

    protected $fillable = [
        'title',
        'image',
        'display_type',
        'status',
    ];

    public static function headingForType(string $displayType): string
    {
        return $displayType === self::TYPE_DISPLAY_2
            ? self::LIST_HEADING_DISPLAY_2
            : self::LIST_HEADING_DISPLAY_1;
    }
}