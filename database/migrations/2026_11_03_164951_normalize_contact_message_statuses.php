<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('contact_messages')->where('status', 'new')->update(['status' => 'unread']);
        DB::table('contact_messages')->where('status', 'in_progress')->update(['status' => 'read']);
        DB::table('contact_messages')->where('status', 'resolved')->update(['status' => 'replied']);

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('status', 20)->default('unread')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('status', 20)->default('new')->change();
        });
    }
};
