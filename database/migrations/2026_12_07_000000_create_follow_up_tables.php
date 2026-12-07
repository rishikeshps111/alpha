<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('follow_up_admins')) {
            Schema::create('follow_up_admins', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->text('passcode');
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('follow_up_files')) {
            Schema::create('follow_up_files', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('title');
                $table->date('file_date');
                $table->string('file_path');
                $table->string('original_filename');
                $table->string('mime_type');
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('follow_up_passcodes')) {
            Schema::create('follow_up_passcodes', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('key', 64)->unique();
                $table->text('passcode');
                $table->timestamps();
            });
        } else {
            Schema::table('follow_up_passcodes', function (Blueprint $table) {
                $table->string('key', 64)->change();
            });
            if (! Schema::hasIndex('follow_up_passcodes', 'follow_up_passcodes_key_unique')) {
                Schema::table('follow_up_passcodes', function (Blueprint $table) {
                    $table->unique('key');
                });
            }
        }

        if (DB::getDriverName() === 'mysql') {
            foreach (['follow_up_admins', 'follow_up_files', 'follow_up_passcodes'] as $name) {
                $engine = DB::selectOne('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$name])?->ENGINE;
                if (strcasecmp((string) $engine, 'InnoDB') !== 0) {
                    DB::statement('ALTER TABLE `'.$name.'` ENGINE=InnoDB');
                }
            }
            $foreignKeys = collect(Schema::getForeignKeys('follow_up_admins'))->pluck('name');
            if (! $foreignKeys->contains('follow_up_admins_user_id_foreign')) {
                Schema::table('follow_up_admins', function (Blueprint $table) {
                    $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_up_passcodes');
        Schema::dropIfExists('follow_up_files');
        Schema::dropIfExists('follow_up_admins');
    }
};
