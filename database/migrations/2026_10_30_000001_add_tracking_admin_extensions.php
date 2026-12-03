<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191)->unique();
            $table->timestamps();
            $table->softDeletes();
        });
        $names = collect(['Training', 'HR', 'Marketing']);
        if (Schema::hasTable('contents')) {
            $names = $names->merge(DB::table('contents')->whereNotNull('category')->distinct()->pluck('category'));
        }
        foreach ($names->map(fn ($name) => trim($name))->filter()->unique() as $name) {
            DB::table('content_categories')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::create('independent_alarms', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->time('alarm_time');
            $table->json('skill_level_ids');
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });
        if (Schema::hasTable('independent_alarm_settings')) {
            $old = DB::table('independent_alarm_settings')->first();
            if ($old && $old->alarm_time) {
                DB::table('independent_alarms')->insert([
                    'title' => $old->title, 'alarm_time' => $old->alarm_time, 'enabled' => $old->enabled,
                    'skill_level_ids' => json_encode(DB::table('skill_levels')->pluck('id')->all()),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        Schema::create('announcement_notices', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('short_description');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('mobile_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('event_key', 191);
            $table->string('type', 40);
            $table->string('title');
            $table->text('message');
            $table->json('data')->nullable();
            $table->timestamp('event_at');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'event_key']);
        });
        Schema::table('daily_level_attempts', function (Blueprint $table) {
            $table->unsignedTinyInteger('experience_score')->nullable();
            $table->string('experience_status', 30)->nullable();
            $table->unsignedTinyInteger('scoring_version')->default(1);
        });
        if (!Schema::hasTable('user_api_tokens')) {
            Schema::create('user_api_tokens', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('token', 64)->unique();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasColumn('user_api_tokens', 'device_id')) {
            Schema::table('user_api_tokens', function (Blueprint $table) {
                $table->string('device_id', 191)->nullable()->index();
                $table->string('device_name', 191)->nullable();
                $table->string('device_platform', 20)->nullable();
            });
        }
        foreach (['mci_achievement' => 'MCI Achievement', 'happy_delivery' => 'Happy Delivery', 'trophy_achievement' => 'Trophy Achievement'] as $slug => $name) {
            DB::table('banner_categories')->insertOrIgnore([
                'slug' => $slug, 'name' => $name, 'sort_order' => 100,
                'status' => 'Inactive', 'requires_monthly_income' => false, 'requires_achievement_month' => false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Existing content, alarms, notices, attempts and login history must be preserved.
        throw new RuntimeException('This data-preserving migration requires a reviewed manual rollback.');
    }
};
