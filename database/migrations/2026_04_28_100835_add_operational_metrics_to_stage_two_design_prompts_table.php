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
            $table->unsignedInteger('generation_latency_ms')->nullable()->after('generation_iterations');
            $table->unsignedInteger('writeback_latency_ms')->nullable()->after('generation_latency_ms');
            $table->unsignedInteger('end_to_end_latency_ms')->nullable()->after('writeback_latency_ms');
            $table->boolean('writeback_attempted')->default(false)->after('end_to_end_latency_ms');
            $table->boolean('writeback_success')->default(false)->after('writeback_attempted');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stage_two_design_prompts', function (Blueprint $table) {
            $table->dropColumn([
                'generation_latency_ms',
                'writeback_latency_ms',
                'end_to_end_latency_ms',
                'writeback_attempted',
                'writeback_success',
            ]);
        });
    }
};
