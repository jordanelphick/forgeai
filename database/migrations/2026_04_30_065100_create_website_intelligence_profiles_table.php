<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_intelligence_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('profile_id', 26)->unique();
            $table->string('source_url');
            $table->string('source_domain')->index();
            $table->string('project_name')->nullable();
            $table->string('crawl_status')->default('pending')->index();
            $table->unsignedSmallInteger('max_crawl_depth')->default(3);
            $table->unsignedInteger('pages_crawled')->default(0);
            $table->unsignedInteger('assets_discovered')->default(0);
            $table->json('coverage_summary')->nullable();
            $table->timestamp('crawled_at')->nullable();
            $table->timestamp('extracted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_intelligence_profiles');
    }
};
