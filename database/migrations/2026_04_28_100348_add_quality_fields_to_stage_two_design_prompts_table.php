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
        Schema::table('stage_two_design_prompts', function (Blueprint $table) {
            $table->unsignedTinyInteger('quality_score')->nullable()->after('generation_mode');
            $table->json('quality_breakdown')->nullable()->after('quality_score');
            $table->unsignedTinyInteger('quality_threshold')->default(80)->after('quality_breakdown');
            $table->boolean('quality_passed')->default(false)->after('quality_threshold');
            $table->json('critique_notes')->nullable()->after('quality_passed');
            $table->unsignedTinyInteger('generation_iterations')->default(1)->after('critique_notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stage_two_design_prompts', function (Blueprint $table) {
            $table->dropColumn([
                'quality_score',
                'quality_breakdown',
                'quality_threshold',
                'quality_passed',
                'critique_notes',
                'generation_iterations',
            ]);
        });
    }
};
