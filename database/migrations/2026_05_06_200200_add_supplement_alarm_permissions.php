<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $now = now();
        $permissions = [
            ['name' => 'List Supplements Alarm', 'slug' => 'supplements_alarms.index'],
            ['name' => 'Add Supplements Alarm', 'slug' => 'supplements_alarms.create'],
            ['name' => 'Edit Supplements Alarm', 'slug' => 'supplements_alarms.edit'],
            ['name' => 'Delete Supplements Alarm', 'slug' => 'supplements_alarms.delete'],
        ];

        foreach ($permissions as $permission) {
            $permissionId = DB::table('permissions')->where('slug', $permission['slug'])->value('id');

            if (!$permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'name' => $permission['name'],
                    'slug' => $permission['slug'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if (Schema::hasTable('role_permission')) {
                $exists = DB::table('role_permission')
                    ->where('role_id', 1)
                    ->where('permission_id', $permissionId)
                    ->exists();

                if (!$exists) {
                    DB::table('role_permission')->insert([
                        'role_id' => 1,
                        'permission_id' => $permissionId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $slugs = [
            'supplements_alarms.index',
            'supplements_alarms.create',
            'supplements_alarms.edit',
            'supplements_alarms.delete',
        ];

        $permissionIds = DB::table('permissions')->whereIn('slug', $slugs)->pluck('id');

        if (Schema::hasTable('role_permission') && $permissionIds->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $permissionIds)->delete();
        }

        DB::table('permissions')->whereIn('slug', $slugs)->delete();
    }
};