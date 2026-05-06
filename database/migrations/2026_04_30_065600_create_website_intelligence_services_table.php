<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_intelligence_services')) {
            return;
        }

        Schema::create('website_intelligence_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_intelligence_profile_id');
            $table->string('service_name');
            $table->string('service_slug')->nullable()->index();
            $table->text('service_description')->nullable();
            $table->json('feature_bullets')->nullable();
            $table->unsignedSmallInteger('display_order')->default(0)->index();
            $table->string('source_url');
            $table->string('selector_path')->nullable();
            $table->unsignedTinyInteger('extraction_confidence')->default(0)->index();
            $table->timestamp('extracted_at')->nullable();
            $table->timestamps();

            $table->foreign('website_intelligence_profile_id', 'wi_services_profile_fk')
                ->references('id')
                ->on('website_intelligence_profiles')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_intelligence_services');
    }
};
