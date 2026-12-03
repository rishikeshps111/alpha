<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE designations ENGINE=InnoDB');

        if (!Schema::hasColumn('roles', 'designation_id')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->unsignedBigInteger('designation_id')->nullable()->after('name');
            });
        }

        $constraintExists = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'roles')
            ->where('CONSTRAINT_NAME', 'roles_designation_id_foreign')
            ->exists();

        if (!$constraintExists) {
            Schema::table('roles', function (Blueprint $table) {
                $table->foreign('designation_id')->references('id')->on('designations')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        $constraintExists = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'roles')
            ->where('CONSTRAINT_NAME', 'roles_designation_id_foreign')
            ->exists();

        Schema::table('roles', function (Blueprint $table) use ($constraintExists) {
            if ($constraintExists) {
                $table->dropForeign('roles_designation_id_foreign');
            }

            if (Schema::hasColumn('roles', 'designation_id')) {
                $table->dropColumn('designation_id');
            }
        });
    }
};