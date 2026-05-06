<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_intelligence_technical_signals')) {
            return;
        }

        Schema::create('website_intelligence_technical_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_intelligence_profile_id');
            $table->foreignId('website_intelligence_page_id')->nullable();
            $table->string('signal_type');
            $table->string('signal_key')->nullable();
            $table->text('signal_value')->nullable();
            $table->json('signal_payload')->nullable();
            $table->boolean('is_issue')->default(false);
            $table->string('issue_severity')->nullable();
            $table->string('source_url');
            $table->string('selector_path')->nullable();
            $table->unsignedTinyInteger('extraction_confidence')->default(0);
            $table->timestamp('extracted_at')->nullable();
            $table->timestamps();

            $table->foreign('website_intelligence_profile_id', 'wi_tech_profile_fk')
                ->references('id')
                ->on('website_intelligence_profiles')
                ->cascadeOnDelete();
            $table->foreign('website_intelligence_page_id', 'wi_tech_page_fk')
                ->references('id')
                ->on('website_intelligence_pages')
                ->nullOnDelete();
            $table->index('signal_type', 'wi_tech_sig_type_idx');
            $table->index('signal_key', 'wi_tech_sig_key_idx');
            $table->index('is_issue', 'wi_tech_is_issue_idx');
            $table->index('issue_severity', 'wi_tech_issue_sev_idx');
            $table->index('extraction_confidence', 'wi_tech_confidence_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_intelligence_technical_signals');
    }
};
