<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('cms_pages', 'image_alt_text')) {
            Schema::table('cms_pages', function (Blueprint $table): void {
                $table->string('image_alt_text', 255)->nullable()->after('featured_image_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cms_pages', 'image_alt_text')) {
            Schema::table('cms_pages', function (Blueprint $table): void {
                $table->dropColumn('image_alt_text');
            });
        }
    }
};
