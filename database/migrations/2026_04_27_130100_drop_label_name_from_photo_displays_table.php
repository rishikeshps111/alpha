<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('photo_displays') && Schema::hasColumn('photo_displays', 'label_name')) {
            Schema::table('photo_displays', function (Blueprint $table) {
                $table->dropColumn('label_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('photo_displays') && !Schema::hasColumn('photo_displays', 'label_name')) {
            Schema::table('photo_displays', function (Blueprint $table) {
                $table->string('label_name')->nullable()->after('id');
            });
        }
    }
};