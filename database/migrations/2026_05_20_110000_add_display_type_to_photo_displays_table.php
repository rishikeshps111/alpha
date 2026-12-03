<?php

use App\Models\PhotoDisplay;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('photo_displays', 'display_type')) {
            Schema::table('photo_displays', function (Blueprint $table) {
                $table->string('display_type')->default(PhotoDisplay::TYPE_DISPLAY_1)->after('image');
                $table->index('display_type');
            });
        }

        DB::table('photo_displays')
            ->whereNull('display_type')
            ->update(['display_type' => PhotoDisplay::TYPE_DISPLAY_1]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('photo_displays', 'display_type')) {
            Schema::table('photo_displays', function (Blueprint $table) {
                $table->dropIndex(['display_type']);
                $table->dropColumn('display_type');
            });
        }
    }
};
