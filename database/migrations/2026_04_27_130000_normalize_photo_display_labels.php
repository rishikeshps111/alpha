<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Replaced by a dedicated drop-column migration.
    }

    public function down(): void
    {
        // Intentionally left empty because normalized label values cannot be restored reliably.
    }
};