<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brief_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('job_id', 26)->unique();
            $table->string('submission_id', 26)->index();
            $table->string('target_url')->nullable();
            $table->string('status', 24)->default('queued')->index();
            $table->string('status_detail', 32)->nullable();
            $table->unsignedInteger('pages_discovered_count')->default(0);
            $table->unsignedInteger('pages_fetched_count')->default(0);
            $table->unsignedInteger('pages_blocked_count')->default(0);
            $table->unsignedInteger('pages_retried_count')->default(0);
            $table->unsignedInteger('pages_analyzed_count')->default(0);
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->unsignedInteger('eta_seconds_remaining')->nullable();
            $table->string('eta_confidence', 12)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('cooldown_until')->nullable();
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('completion_email_sent_at')->nullable();
            $table->string('completion_email_state', 16)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brief_jobs');
    }
};
