<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blogs', function (Blueprint $table): void {
            if (! Schema::hasColumn('blogs', 'detail_image_path')) {
                $table->string('detail_image_path')->nullable()->after('cover_image_alt_text');
            }
            if (! Schema::hasColumn('blogs', 'tags')) {
                $table->string('tags', 500)->nullable()->after('status');
            }
            if (! Schema::hasColumn('blogs', 'editorial_highlight')) {
                $table->text('editorial_highlight')->nullable()->after('body');
            }
        });
    }

    public function down(): void
    {
        Schema::table('blogs', function (Blueprint $table): void {
            $drops = array_filter([
                Schema::hasColumn('blogs', 'detail_image_path') ? 'detail_image_path' : null,
                Schema::hasColumn('blogs', 'tags') ? 'tags' : null,
                Schema::hasColumn('blogs', 'editorial_highlight') ? 'editorial_highlight' : null,
            ]);
            if ($drops !== []) {
                $table->dropColumn($drops);
            }
        });
    }
};
