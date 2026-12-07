<?php

use App\Models\FollowUpAdmin;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('follow_up_admins', 'passcode_hash')) {
            Schema::table('follow_up_admins', function (Blueprint $table) {
                $table->string('passcode_hash', 64)->nullable();
            });
        }

        FollowUpAdmin::query()->whereNull('passcode_hash')->orderBy('id')->chunk(100, function ($admins) {
            foreach ($admins as $admin) {
                DB::table('follow_up_admins')->where('id', $admin->id)->update([
                    'passcode_hash' => FollowUpAdmin::passcodeHash($admin->passcode),
                ]);
            }
        });

        $duplicate = DB::table('follow_up_admins')->select('passcode_hash')
            ->whereNotNull('passcode_hash')->groupBy('passcode_hash')->havingRaw('COUNT(*) > 1')->exists();
        if ($duplicate) {
            throw new RuntimeException('Follow Up admins already share a passcode. Assign distinct passcodes before retrying this migration.');
        }

        if (! Schema::hasIndex('follow_up_admins', 'follow_up_admins_passcode_hash_unique')) {
            Schema::table('follow_up_admins', function (Blueprint $table) {
                $table->unique('passcode_hash');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('follow_up_admins', 'follow_up_admins_passcode_hash_unique')) {
            Schema::table('follow_up_admins', function (Blueprint $table) {
                $table->dropUnique('follow_up_admins_passcode_hash_unique');
            });
        }
        if (Schema::hasColumn('follow_up_admins', 'passcode_hash')) {
            Schema::table('follow_up_admins', function (Blueprint $table) {
                $table->dropColumn('passcode_hash');
            });
        }
    }
};
