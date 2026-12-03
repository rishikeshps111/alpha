<?php

use App\Models\Admin;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->boolean('is_protected')->default(false)->after('role_id');
        });

        $adminRoleId = DB::table('roles')
            ->where('name', 'Admin')
            ->value('id') ?? 1;

        $primaryAdmin = DB::table('admins')
            ->where('email', Admin::PRIMARY_ADMIN_EMAIL)
            ->first();

        if ($primaryAdmin) {
            DB::table('admins')
                ->where('id', $primaryAdmin->id)
                ->update([
                    'name' => $primaryAdmin->name ?: 'Admin',
                    'role_id' => $adminRoleId,
                    'is_protected' => true,
                    'updated_at' => now(),
                ]);
        } else {
            DB::table('admins')->insert([
                'name' => 'Admin',
                'email' => Admin::PRIMARY_ADMIN_EMAIL,
                'password' => Hash::make('admin123'),
                'show_password' => 'admin123',
                'role_id' => $adminRoleId,
                'is_protected' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::unprepared('DROP TRIGGER IF EXISTS prevent_protected_admin_delete');
        DB::unprepared(
            <<<'SQL'
            CREATE TRIGGER prevent_protected_admin_delete
            BEFORE DELETE ON admins
            FOR EACH ROW
            BEGIN
                IF OLD.is_protected = 1 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Protected admin accounts cannot be deleted';
                END IF;
            END
            SQL
        );
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS prevent_protected_admin_delete');

        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn('is_protected');
        });
    }
};