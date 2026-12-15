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
        Schema::table('cms_pages', function (Blueprint $table) {
            $table->string('page_key')->nullable()->unique()->after('slug');
            $table->string('page_type', 32)->nullable()->after('page_key');
            $table->text('description')->nullable()->after('body');
            $table->string('featured_image_path')->nullable()->after('description');
            $table->boolean('is_active')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cms_pages', function (Blueprint $table) {
            $table->dropUnique('cms_pages_page_key_unique');
            $table->dropColumn(['page_key', 'page_type', 'description', 'featured_image_path', 'is_active']);
        });
    }
};
