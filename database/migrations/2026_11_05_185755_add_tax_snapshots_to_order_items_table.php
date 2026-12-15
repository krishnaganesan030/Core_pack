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
        Schema::table('order_items', function (Blueprint $table): void {
            $table->unsignedInteger('tax_rate_basis_points')->nullable();
            $table->unsignedBigInteger('unit_tax_minor')->nullable();
            $table->unsignedBigInteger('line_subtotal_minor')->nullable();
            $table->unsignedBigInteger('line_tax_minor')->nullable();
            $table->unsignedBigInteger('line_total_with_tax_minor')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn([
                'tax_rate_basis_points',
                'unit_tax_minor',
                'line_subtotal_minor',
                'line_tax_minor',
                'line_total_with_tax_minor',
            ]);
        });
    }
};
