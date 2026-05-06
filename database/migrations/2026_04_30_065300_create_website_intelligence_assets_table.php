<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_intelligence_assets')) {
            return;
        }

        Schema::create('website_intelligence_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_intelligence_profile_id');
            $table->foreignId('website_intelligence_page_id')->nullable();
            $table->string('asset_url');
            $table->string('asset_type')->index();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->unsignedInteger('width_px')->nullable();
            $table->unsignedInteger('height_px')->nullable();
            $table->boolean('is_logo')->default(false)->index();
            $table->string('usage_context')->nullable();
            $table->string('asset_purpose')->nullable();
            $table->string('source_url');
            $table->string('selector_path')->nullable();
            $table->unsignedTinyInteger('extraction_confidence')->default(0)->index();
            $table->timestamp('extracted_at')->nullable();
            $table->timestamps();

            $table->foreign('website_intelligence_profile_id', 'wi_assets_profile_fk')
                ->references('id')
                ->on('website_intelligence_profiles')
                ->cascadeOnDelete();
            $table->foreign('website_intelligence_page_id', 'wi_assets_page_fk')
                ->references('id')
                ->on('website_intelligence_pages')
                ->nullOnDelete();
            $table->unique(['website_intelligence_profile_id', 'asset_url'], 'website_intel_assets_profile_asset_url_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_intelligence_assets');
    }
};
