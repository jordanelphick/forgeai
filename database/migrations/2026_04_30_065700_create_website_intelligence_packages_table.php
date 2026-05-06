<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_intelligence_packages')) {
            return;
        }

        Schema::create('website_intelligence_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_intelligence_profile_id');
            $table->string('package_name');
            $table->string('package_slug')->nullable()->index();
            $table->string('price_label')->nullable();
            $table->string('billing_period')->nullable();
            $table->string('currency_code', 3)->nullable();
            $table->text('package_description')->nullable();
            $table->json('inclusions')->nullable();
            $table->string('cta_label')->nullable();
            $table->string('cta_url')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedSmallInteger('display_order')->default(0)->index();
            $table->string('source_url');
            $table->string('selector_path')->nullable();
            $table->unsignedTinyInteger('extraction_confidence')->default(0)->index();
            $table->timestamp('extracted_at')->nullable();
            $table->timestamps();

            $table->foreign('website_intelligence_profile_id', 'wi_packages_profile_fk')
                ->references('id')
                ->on('website_intelligence_profiles')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_intelligence_packages');
    }
};
