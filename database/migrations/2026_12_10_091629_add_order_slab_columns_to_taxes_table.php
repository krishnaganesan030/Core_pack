<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taxes', function (Blueprint $table): void {
            if (! Schema::hasColumn('taxes', 'min_order_amount')) {
                $table->decimal('min_order_amount', 12, 2)->default(0)->after('rate_basis_points');
            }
            if (! Schema::hasColumn('taxes', 'max_order_amount')) {
                $table->decimal('max_order_amount', 12, 2)->nullable()->after('min_order_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('taxes', function (Blueprint $table): void {
            $table->dropColumn(['min_order_amount', 'max_order_amount']);
        });
    }
};
