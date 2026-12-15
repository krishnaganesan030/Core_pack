<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('title');
            $table->string('alt_text')->nullable();
            $table->string('folder', 64)->default('general')->index();
            $table->string('file_hash', 64)->index();
            $table->string('normalized_name')->index();
            $table->string('original_filename');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('vendor_id')->nullable()->index();
            $table->timestamps();

            $table->index(['normalized_name', 'file_size']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_assets');
    }
};
