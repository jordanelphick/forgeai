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
        Schema::create('stage_two_design_prompts', function (Blueprint $table) {
            $table->id();
            $table->string('stage_id', 26)->unique();
            $table->string('source_page_id')->nullable()->index();
            $table->string('project_name');
            $table->string('status')->nullable();
            $table->string('recommended_style');
            $table->json('priority_pages');
            $table->json('suggested_color_palette');
            $table->json('key_conversion_elements');
            $table->json('galileo_prompts');
            $table->json('figma_ai_prompts');
            $table->json('uizard_relume_prompts');
            $table->text('master_design_brief');
            $table->json('input_payload');
            $table->unsignedInteger('prompt_version')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stage_two_design_prompts');
    }
};
