<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_intelligence_change_log')) {
            return;
        }

        Schema::create('website_intelligence_change_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_intelligence_profile_id');
            $table->foreignId('website_intelligence_page_id')->nullable();
            $table->string('change_type');
            $table->string('change_severity')->nullable();
            $table->string('content_hash', 64)->nullable();
            $table->json('change_payload')->nullable();
            $table->unsignedInteger('snapshot_version')->default(1);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('source_url');
            $table->unsignedTinyInteger('extraction_confidence')->default(0);
            $table->timestamp('extracted_at')->nullable();
            $table->timestamps();

            $table->foreign('website_intelligence_profile_id', 'wi_changelog_profile_fk')
                ->references('id')
                ->on('website_intelligence_profiles')
                ->cascadeOnDelete();
            $table->foreign('website_intelligence_page_id', 'wi_changelog_page_fk')
                ->references('id')
                ->on('website_intelligence_pages')
                ->nullOnDelete();
            $table->index('change_type', 'wi_chlog_type_idx');
            $table->index('change_severity', 'wi_chlog_severity_idx');
            $table->index('content_hash', 'wi_chlog_hash_idx');
            $table->index('snapshot_version', 'wi_chlog_snapshot_idx');
            $table->index('extraction_confidence', 'wi_chlog_confidence_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_intelligence_change_log');
    }
};
