<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_intelligence_compliance_signals')) {
            return;
        }

        Schema::create('website_intelligence_compliance_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_intelligence_profile_id');
            $table->foreignId('website_intelligence_page_id')->nullable();
            $table->string('signal_type');
            $table->string('signal_key')->nullable();
            $table->text('signal_value')->nullable();
            $table->json('signal_payload')->nullable();
            $table->boolean('is_present')->default(false);
            $table->string('source_url');
            $table->string('selector_path')->nullable();
            $table->unsignedTinyInteger('extraction_confidence')->default(0);
            $table->timestamp('extracted_at')->nullable();
            $table->timestamps();

            $table->foreign('website_intelligence_profile_id', 'wi_comp_profile_fk')
                ->references('id')
                ->on('website_intelligence_profiles')
                ->cascadeOnDelete();
            $table->foreign('website_intelligence_page_id', 'wi_comp_page_fk')
                ->references('id')
                ->on('website_intelligence_pages')
                ->nullOnDelete();
            $table->index('signal_type', 'wi_comp_sig_type_idx');
            $table->index('signal_key', 'wi_comp_sig_key_idx');
            $table->index('is_present', 'wi_comp_is_present_idx');
            $table->index('extraction_confidence', 'wi_comp_confidence_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_intelligence_compliance_signals');
    }
};
