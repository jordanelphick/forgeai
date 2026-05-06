<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_intelligence_navigation_maps')) {
            return;
        }

        Schema::create('website_intelligence_navigation_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_intelligence_profile_id');
            $table->string('section_type')->index();
            $table->string('label')->nullable();
            $table->string('from_url')->nullable();
            $table->string('to_url')->nullable();
            $table->unsignedSmallInteger('click_depth')->default(0)->index();
            $table->boolean('is_orphan_page')->default(false)->index();
            $table->boolean('is_external')->default(false)->index();
            $table->json('navigation_metadata')->nullable();
            $table->string('source_url');
            $table->string('selector_path')->nullable();
            $table->unsignedTinyInteger('extraction_confidence')->default(0)->index();
            $table->timestamp('extracted_at')->nullable();
            $table->timestamps();

            $table->foreign('website_intelligence_profile_id', 'wi_nav_profile_fk')
                ->references('id')
                ->on('website_intelligence_profiles')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_intelligence_navigation_maps');
    }
};
