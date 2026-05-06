<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_intelligence_conversion_signals')) {
            return;
        }

        Schema::create('website_intelligence_conversion_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_intelligence_profile_id');
            $table->foreignId('website_intelligence_page_id')->nullable();
            $table->string('signal_type');
            $table->text('signal_label')->nullable();
            $table->text('signal_value')->nullable();
            $table->json('signal_payload')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->string('funnel_stage')->nullable();
            $table->string('source_url');
            $table->string('selector_path')->nullable();
            $table->unsignedTinyInteger('extraction_confidence')->default(0);
            $table->timestamp('extracted_at')->nullable();
            $table->timestamps();

            $table->foreign('website_intelligence_profile_id', 'wi_conv_profile_fk')
                ->references('id')
                ->on('website_intelligence_profiles')
                ->cascadeOnDelete();
            $table->foreign('website_intelligence_page_id', 'wi_conv_page_fk')
                ->references('id')
                ->on('website_intelligence_pages')
                ->nullOnDelete();
            $table->index('signal_type', 'wi_conv_sig_type_idx');
            $table->index('is_primary', 'wi_conv_is_primary_idx');
            $table->index('funnel_stage', 'wi_conv_funnel_stage_idx');
            $table->index('extraction_confidence', 'wi_conv_confidence_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_intelligence_conversion_signals');
    }
};
