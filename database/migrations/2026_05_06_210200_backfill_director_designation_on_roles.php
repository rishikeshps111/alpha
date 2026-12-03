<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $designationId = DB::table('designations')
            ->where('name', 'Director')
            ->value('id');

        if (!$designationId) {
            return;
        }

        DB::table('roles')
            ->whereNull('designation_id')
            ->where('name', 'like', '%Director%')
            ->update([
                'designation_id' => $designationId,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        $designationId = DB::table('designations')
            ->where('name', 'Director')
            ->value('id');

        if (!$designationId) {
            return;
        }

        DB::table('roles')
            ->where('designation_id', $designationId)
            ->where('name', 'like', '%Director%')
            ->update([
                'designation_id' => null,
                'updated_at' => now(),
            ]);
    }
};