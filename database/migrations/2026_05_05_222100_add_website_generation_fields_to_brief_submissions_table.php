<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brief_submissions', function (Blueprint $table) {
            $table->json('website_build_spec')->nullable()->after('iteration_generated_at');
            $table->string('website_generation_status', 32)->nullable()->index()->after('website_build_spec');
            $table->unsignedInteger('website_generation_version')->default(0)->after('website_generation_status');
            $table->string('website_artifact_path')->nullable()->after('website_generation_version');
            $table->json('website_artifact_manifest')->nullable()->after('website_artifact_path');
            $table->string('website_preview_url')->nullable()->after('website_artifact_manifest');
            $table->text('website_generation_last_error')->nullable()->after('website_preview_url');
            $table->timestamp('website_generation_started_at')->nullable()->after('website_generation_last_error');
            $table->timestamp('website_generation_finished_at')->nullable()->after('website_generation_started_at');
        });
    }

    public function down(): void
    {
        Schema::table('brief_submissions', function (Blueprint $table) {
            $table->dropColumn([
                'website_build_spec',
                'website_generation_status',
                'website_generation_version',
                'website_artifact_path',
                'website_artifact_manifest',
                'website_preview_url',
                'website_generation_last_error',
                'website_generation_started_at',
                'website_generation_finished_at',
            ]);
        });
    }
};
