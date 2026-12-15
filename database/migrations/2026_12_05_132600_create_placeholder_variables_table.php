<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('placeholder_variables', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('token', 120);
            $table->string('label', 150);
            $table->string('category', 40)->default('general')->index();
            $table->text('description')->nullable();
            $table->string('sample_value', 255)->nullable();
            $table->string('default_fallback', 255)->nullable();
            $table->string('resolver_type', 40)->default('static_setting');
            $table->json('resolver_config')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('placeholder_variables');
    }
};
