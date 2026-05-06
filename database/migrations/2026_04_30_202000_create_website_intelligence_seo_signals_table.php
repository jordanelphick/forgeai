<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_intelligence_seo_signals')) {
            return;
        }

        Schema::create('website_intelligence_seo_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_intelligence_profile_id');
            $table->foreignId('website_intelligence_page_id')->nullable();
            $table->string('signal_type')->index();
            $table->string('signal_key')->nullable()->index();
            $table->text('signal_value')->nullable();
            $table->json('signal_payload')->nullable();
            $table->boolean('is_issue')->default(false)->index();
            $table->string('issue_severity')->nullable()->index();
            $table->string('source_url');
            $table->string('selector_path')->nullable();
            $table->unsignedTinyInteger('extraction_confidence')->default(0)->index();
            $table->timestamp('extracted_at')->nullable();
            $table->timestamps();

            $table->foreign('website_intelligence_profile_id', 'wi_seo_profile_fk')
                ->references('id')
                ->on('website_intelligence_profiles')
                ->cascadeOnDelete();
            $table->foreign('website_intelligence_page_id', 'wi_seo_page_fk')
                ->references('id')
                ->on('website_intelligence_pages')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_intelligence_seo_signals');
    }
};
