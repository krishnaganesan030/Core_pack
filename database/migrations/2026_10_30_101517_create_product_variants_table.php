<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Shop tables are defined together in the consolidated domain migration.
    }

    public function down(): void
    {
        // Shop tables are dropped by the consolidated domain migration.
    }
};
