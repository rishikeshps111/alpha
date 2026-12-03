<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE sessions_schedule MODIFY zoom_link VARCHAR(255) NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE sessions_schedule SET zoom_link = '' WHERE zoom_link IS NULL");
            DB::statement('ALTER TABLE sessions_schedule MODIFY zoom_link VARCHAR(255) NOT NULL');
        }
    }
};