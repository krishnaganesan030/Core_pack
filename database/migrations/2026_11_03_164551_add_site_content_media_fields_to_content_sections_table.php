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
            $table->string('title')->nullable()->after('section_key');
            $table->string('video_path')->nullable()->after('image_path');
            $table->string('video_url')->nullable()->after('video_path');
            $table->json('tags')->nullable()->after('video_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('content_sections', function (Blueprint $table): void {
            $table->dropColumn(['title', 'video_path', 'video_url', 'tags']);
        });
    }
};
