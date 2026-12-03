<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop existing user_emojis mapping table
        Schema::dropIfExists('user_emojis');
        Schema::dropIfExists('emojis');

        // Create master emojis table
        Schema::create('emojis', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('emoji')->charset('utf8mb4')->collation('utf8mb4_unicode_ci');
            $table->timestamps();
        });

        // Add emoji_id to users table
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('emoji_id')->nullable()->after('api_token');
            $table->foreign('emoji_id')->references('id')->on('emojis')->onDelete('set null');
        });

        // Seed master emojis
        $emojis = [
            '😊', // happy
            '😔', // sad
            '🤩', // exited (excited)
            '🥰', // love smile
            '🤗', // hug
            '🤔', // wonder
            '😡', // angry
            '😕', // confuse
            '😢', // cry
            '😐'  // no emotion
        ];

        $now = now();
        $insertData = array_map(fn($emoji) => [
            'emoji' => $emoji,
            'created_at' => $now,
            'updated_at' => $now,
        ], $emojis);

        DB::table('emojis')->insert($insertData);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['emoji_id']);
            $table->dropColumn('emoji_id');
        });

        Schema::dropIfExists('emojis');
    }
};
