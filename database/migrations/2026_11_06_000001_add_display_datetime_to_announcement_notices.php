<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::table('announcement_notices', function (Blueprint $table) {
            $table->string('display_datetime', 16)->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('announcement_notices', fn (Blueprint $table) => $table->dropColumn('display_datetime'));
    }
};
