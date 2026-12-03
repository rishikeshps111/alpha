<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private string $indexName = 'users_email_unique_enforced';

    public function up(): void
    {
        if ($this->hasAnyUniqueEmailIndex()) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('email', $this->indexName);
        });
    }

    public function down(): void
    {
        if (!$this->hasNamedIndex($this->indexName)) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique($this->indexName);
        });
    }

    private function hasAnyUniqueEmailIndex(): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', 'users')
            ->where('column_name', 'email')
            ->where('non_unique', 0)
            ->exists();
    }

    private function hasNamedIndex(string $indexName): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', 'users')
            ->where('index_name', $indexName)
            ->exists();
    }
};