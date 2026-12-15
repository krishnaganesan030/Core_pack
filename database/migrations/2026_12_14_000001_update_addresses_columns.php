<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table): void {
            if (Schema::hasColumn('addresses', 'recipient_name')) {
                $table->renameColumn('recipient_name', 'full_name');
            }
            if (Schema::hasColumn('addresses', 'line_1')) {
                $table->renameColumn('line_1', 'address_line1');
            }
            if (Schema::hasColumn('addresses', 'line_2')) {
                $table->renameColumn('line_2', 'address_line2');
            }
            if (Schema::hasColumn('addresses', 'country_code')) {
                $table->renameColumn('country_code', 'country');
            }
            if (! Schema::hasColumn('addresses', 'email')) {
                $table->string('email')->nullable()->after('label');
            }
        });
    }

    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table): void {
            if (Schema::hasColumn('addresses', 'full_name')) {
                $table->renameColumn('full_name', 'recipient_name');
            }
            if (Schema::hasColumn('addresses', 'address_line1')) {
                $table->renameColumn('address_line1', 'line_1');
            }
            if (Schema::hasColumn('addresses', 'address_line2')) {
                $table->renameColumn('address_line2', 'line_2');
            }
            if (Schema::hasColumn('addresses', 'country')) {
                $table->renameColumn('country', 'country_code');
            }
            if (Schema::hasColumn('addresses', 'email')) {
                $table->dropColumn('email');
            }
        });
    }
};
