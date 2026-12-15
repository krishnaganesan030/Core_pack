<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table): void {
            if (! Schema::hasColumn('newsletter_subscribers', 'is_read')) {
                $table->boolean('is_read')->default(false)->after('unsubscribed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table): void {
            if (Schema::hasColumn('newsletter_subscribers', 'is_read')) {
                $table->dropColumn('is_read');
            }
        });
    }
};
