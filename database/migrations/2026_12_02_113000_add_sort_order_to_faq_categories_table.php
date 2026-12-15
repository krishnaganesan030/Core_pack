<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('faq_categories', 'sort_order')) {
            Schema::table('faq_categories', function (Blueprint $table): void {
                $table->unsignedInteger('sort_order')->default(0)->after('status');
            });

            DB::table('faq_categories')
                ->orderBy('id')
                ->get(['id'])
                ->each(function (object $row, int $index): void {
                    DB::table('faq_categories')
                        ->where('id', $row->id)
                        ->update(['sort_order' => $index + 1]);
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('faq_categories', 'sort_order')) {
            Schema::table('faq_categories', function (Blueprint $table): void {
                $table->dropColumn('sort_order');
            });
        }
    }
};
