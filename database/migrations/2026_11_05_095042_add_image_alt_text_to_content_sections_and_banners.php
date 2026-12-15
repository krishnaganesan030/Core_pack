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
        Schema::table('content_sections', function (Blueprint $table): void {
            $table->string('image_alt_text')->nullable()->after('image_path');
        });

        Schema::table('banners', function (Blueprint $table): void {
            $table->string('image_alt_text')->nullable()->after('image_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table): void {
            $table->dropColumn('image_alt_text');
        });

        Schema::table('content_sections', function (Blueprint $table): void {
            $table->dropColumn('image_alt_text');
        });
    }
};
