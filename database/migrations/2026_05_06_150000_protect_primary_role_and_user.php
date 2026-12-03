<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('roles', 'is_protected')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->boolean('is_protected')->default(false)->after('access');
            });
        }

        if (!Schema::hasColumn('users', 'is_protected')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_protected')->default(false)->after('role');
            });
        }

        $now = now();

        $this->normalizePrimaryRole($now);
        $this->syncAllPermissionsToPrimaryRole($now);
        $this->normalizePrimaryUser($now);
        $this->createProtectionTriggers();
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS prevent_protected_role_update');
        DB::unprepared('DROP TRIGGER IF EXISTS prevent_protected_role_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS prevent_protected_user_update');
        DB::unprepared('DROP TRIGGER IF EXISTS prevent_protected_user_delete');

        if (Schema::hasColumn('roles', 'is_protected')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropColumn('is_protected');
            });
        }

        if (Schema::hasColumn('users', 'is_protected')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_protected');
            });
        }
    }

    private function normalizePrimaryRole($now): void
    {
        $primaryRole = DB::table('roles')->where('id', Role::PRIMARY_ROLE_ID)->first();
        $namedAdminRole = DB::table('roles')
            ->where('name', Role::PRIMARY_ROLE_NAME)
            ->orderBy('id')
            ->first();

        if (!$primaryRole && $namedAdminRole && (int) $namedAdminRole->id !== Role::PRIMARY_ROLE_ID) {
            $oldRoleId = (int) $namedAdminRole->id;

            DB::table('users')->where('role', (string) $oldRoleId)->update([
                'role' => (string) Role::PRIMARY_ROLE_ID,
                'updated_at' => $now,
            ]);

            if (Schema::hasTable('admins')) {
                DB::table('admins')->where('role_id', $oldRoleId)->update([
                    'role_id' => Role::PRIMARY_ROLE_ID,
                    'updated_at' => $now,
                ]);
            }

            if (Schema::hasTable('role_permission')) {
                DB::table('role_permission')->where('role_id', $oldRoleId)->update([
                    'role_id' => Role::PRIMARY_ROLE_ID,
                    'updated_at' => $now,
                ]);
            }

            DB::table('roles')->where('id', $oldRoleId)->update([
                'id' => Role::PRIMARY_ROLE_ID,
                'name' => Role::PRIMARY_ROLE_NAME,
                'access' => 'Yes',
                'is_protected' => true,
                'updated_at' => $now,
            ]);
        } elseif ($primaryRole) {
            DB::table('roles')->where('id', Role::PRIMARY_ROLE_ID)->update([
                'name' => Role::PRIMARY_ROLE_NAME,
                'access' => 'Yes',
                'is_protected' => true,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('roles')->insert([
                'id' => Role::PRIMARY_ROLE_ID,
                'name' => Role::PRIMARY_ROLE_NAME,
                'level' => null,
                'target_users' => null,
                'access' => 'Yes',
                'is_protected' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $duplicateRoleIds = DB::table('roles')
            ->where('name', Role::PRIMARY_ROLE_NAME)
            ->where('id', '!=', Role::PRIMARY_ROLE_ID)
            ->pluck('id');

        foreach ($duplicateRoleIds as $duplicateRoleId) {
            DB::table('users')->where('role', (string) $duplicateRoleId)->update([
                'role' => (string) Role::PRIMARY_ROLE_ID,
                'updated_at' => $now,
            ]);

            if (Schema::hasTable('admins')) {
                DB::table('admins')->where('role_id', $duplicateRoleId)->update([
                    'role_id' => Role::PRIMARY_ROLE_ID,
                    'updated_at' => $now,
                ]);
            }

            if (Schema::hasTable('role_permission')) {
                DB::table('role_permission')->where('role_id', $duplicateRoleId)->update([
                    'role_id' => Role::PRIMARY_ROLE_ID,
                    'updated_at' => $now,
                ]);
            }

            DB::table('roles')->where('id', $duplicateRoleId)->delete();
        }
    }

    private function syncAllPermissionsToPrimaryRole($now): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('role_permission')) {
            return;
        }

        $permissionIds = DB::table('permissions')->pluck('id');

        foreach ($permissionIds as $permissionId) {
            $exists = DB::table('role_permission')
                ->where('role_id', Role::PRIMARY_ROLE_ID)
                ->where('permission_id', $permissionId)
                ->exists();

            if (!$exists) {
                DB::table('role_permission')->insert([
                    'role_id' => Role::PRIMARY_ROLE_ID,
                    'permission_id' => $permissionId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    private function normalizePrimaryUser($now): void
    {
        $primaryUser = DB::table('users')->where('id', User::PRIMARY_USER_ID)->first();
        $emailOwner = DB::table('users')
            ->where('email', User::PRIMARY_USER_EMAIL)
            ->where('id', '!=', User::PRIMARY_USER_ID)
            ->first();

        if ($emailOwner) {
            DB::table('users')->where('id', $emailOwner->id)->update([
                'email' => 'legacy-admin-' . $emailOwner->id . '@local.invalid',
                'updated_at' => $now,
            ]);
        }

        $defaultPhone = $primaryUser->phone ?? '9999999999';
        $defaultWhatsapp = $primaryUser->whatsapp_no ?? $defaultPhone;
        $defaultMobile = $primaryUser->mobile_no ?? $defaultPhone;

        if ($primaryUser) {
            DB::table('users')->where('id', User::PRIMARY_USER_ID)->update([
                'name' => $primaryUser->name ?: 'Admin',
                'email' => User::PRIMARY_USER_EMAIL,
                'phone' => $defaultPhone,
                'mobile_no' => $defaultMobile,
                'whatsapp_no' => $defaultWhatsapp,
                'role' => (string) Role::PRIMARY_ROLE_ID,
                'status' => 'Active',
                'user_color' => $primaryUser->user_color ?: 'none',
                'is_protected' => true,
                'updated_at' => $now,
            ]);

            return;
        }

        DB::table('users')->insert([
            'id' => User::PRIMARY_USER_ID,
            'name' => 'Admin',
            'email' => User::PRIMARY_USER_EMAIL,
            'password' => Hash::make('admin123'),
            'show_password' => 'admin123',
            'distributor_id' => '1',
            'whatsapp_no' => '9999999999',
            'phone' => '9999999999',
            'mobile_no' => '9999999999',
            'user_color' => 'none',
            'role' => (string) Role::PRIMARY_ROLE_ID,
            'status' => 'Active',
            'is_protected' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function createProtectionTriggers(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS prevent_protected_role_update');
        DB::unprepared('DROP TRIGGER IF EXISTS prevent_protected_role_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS prevent_protected_user_update');
        DB::unprepared('DROP TRIGGER IF EXISTS prevent_protected_user_delete');

        DB::unprepared(
            <<<'SQL'
            CREATE TRIGGER prevent_protected_role_update
            BEFORE UPDATE ON roles
            FOR EACH ROW
            BEGIN
                IF OLD.id = 1 OR OLD.is_protected = 1 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Protected roles cannot be edited';
                END IF;
            END
            SQL
        );

        DB::unprepared(
            <<<'SQL'
            CREATE TRIGGER prevent_protected_role_delete
            BEFORE DELETE ON roles
            FOR EACH ROW
            BEGIN
                IF OLD.id = 1 OR OLD.is_protected = 1 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Protected roles cannot be deleted';
                END IF;
            END
            SQL
        );

        DB::unprepared(
            <<<'SQL'
            CREATE TRIGGER prevent_protected_user_update
            BEFORE UPDATE ON users
            FOR EACH ROW
            BEGIN
                IF OLD.id = 1 OR OLD.is_protected = 1 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Protected users cannot be edited';
                END IF;
            END
            SQL
        );

        DB::unprepared(
            <<<'SQL'
            CREATE TRIGGER prevent_protected_user_delete
            BEFORE DELETE ON users
            FOR EACH ROW
            BEGIN
                IF OLD.id = 1 OR OLD.is_protected = 1 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Protected users cannot be deleted';
                END IF;
            END
            SQL
        );
    }
};