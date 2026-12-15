<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('content_sections', function (Blueprint $table) {
            $table->json('elements')->nullable()->after('form_fields');
            $table->index(['page_key', 'is_active', 'sort_order'], 'content_sections_public_order_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('content_sections', function (Blueprint $table) {
            $table->dropIndex('content_sections_public_order_index');
            $table->dropColumn('elements');
        });
    }
};
