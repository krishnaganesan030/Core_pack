<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ui_field_configs', function (Blueprint $table): void {
            $table->id();
            $table->string('module', 80)->index();
            $table->string('field_key', 100);
            $table->string('custom_label', 255)->nullable();
            $table->string('custom_placeholder', 500)->nullable();
            $table->text('guideline_text')->nullable();
            $table->boolean('is_required_override')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['module', 'field_key'], 'ui_field_configs_module_field_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ui_field_configs');
    }
};
