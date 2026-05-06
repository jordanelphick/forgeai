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
            $table->text('strategy_summary')->nullable()->after('status');
            $table->json('assumptions')->nullable()->after('strategy_summary');
            $table->json('missing_inputs')->nullable()->after('assumptions');
            $table->json('audience_segments')->nullable()->after('missing_inputs');
            $table->json('conversion_strategy')->nullable()->after('key_conversion_elements');
            $table->json('design_directions')->nullable()->after('uizard_relume_prompts');
            $table->string('generation_mode', 32)->default('rules')->after('input_payload');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stage_two_design_prompts', function (Blueprint $table) {
            $table->dropColumn([
                'strategy_summary',
                'assumptions',
                'missing_inputs',
                'audience_segments',
                'conversion_strategy',
                'design_directions',
                'generation_mode',
            ]);
        });
    }
};
