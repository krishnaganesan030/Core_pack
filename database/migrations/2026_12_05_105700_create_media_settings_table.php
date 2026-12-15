<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('max_image_size_kb')->default(5120);
            $table->unsignedInteger('max_video_size_kb')->default(25600);
            $table->json('allowed_image_mimes');
            $table->json('allowed_video_mimes');
            $table->unsignedInteger('min_image_width')->default(400);
            $table->unsignedInteger('min_image_height')->default(400);
            $table->unsignedInteger('max_image_width')->default(4096);
            $table->unsignedInteger('max_image_height')->default(4096);
            $table->string('duplicate_handling_mode', 40)->default('skip_and_reuse');
            $table->boolean('allow_external_urls_in_sheet')->default(true);
            $table->unsignedInteger('max_zip_size_kb')->default(102400);
            $table->timestamps();
        });

        DB::table('media_settings')->insert([
            'max_image_size_kb' => 5120,
            'max_video_size_kb' => 25600,
            'allowed_image_mimes' => json_encode(['jpg', 'jpeg', 'png', 'webp']),
            'allowed_video_mimes' => json_encode(['mp4', 'webm']),
            'min_image_width' => 400,
            'min_image_height' => 400,
            'max_image_width' => 4096,
            'max_image_height' => 4096,
            'duplicate_handling_mode' => 'skip_and_reuse',
            'allow_external_urls_in_sheet' => true,
            'max_zip_size_kb' => 102400,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('media_settings');
    }
};
