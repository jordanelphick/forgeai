<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_intelligence_pages')) {
            return;
        }

        Schema::create('website_intelligence_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_intelligence_profile_id');
            $table->string('page_url');
            $table->string('url_path')->nullable();
            $table->string('page_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('h1_heading')->nullable();
            $table->string('page_type')->nullable()->index();
            $table->unsignedSmallInteger('crawl_depth')->default(0)->index();
            $table->boolean('is_primary_navigation')->default(false);
            $table->json('design_tokens')->nullable();
            $table->longText('content_snapshot')->nullable();
            $table->string('source_url');
            $table->string('selector_path')->nullable();
            $table->unsignedTinyInteger('extraction_confidence')->default(0)->index();
            $table->timestamp('extracted_at')->nullable();
            $table->timestamps();

            $table->foreign('website_intelligence_profile_id', 'wi_pages_profile_fk')
                ->references('id')
                ->on('website_intelligence_profiles')
                ->cascadeOnDelete();
            $table->unique(['website_intelligence_profile_id', 'page_url'], 'website_intel_pages_profile_page_url_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_intelligence_pages');
    }
};
