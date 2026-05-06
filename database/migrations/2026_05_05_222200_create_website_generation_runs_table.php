<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_generation_runs', function (Blueprint $table) {
            $table->id();
            $table->string('run_id', 26)->unique();
            $table->string('submission_id', 26)->index();
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 32)->default('queued')->index();
            $table->json('build_spec_payload');
            $table->json('agent_topology')->nullable();
            $table->json('agent_run_refs')->nullable();
            $table->json('artifact_manifest')->nullable();
            $table->string('artifact_root_path')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_generation_runs');
    }
};
