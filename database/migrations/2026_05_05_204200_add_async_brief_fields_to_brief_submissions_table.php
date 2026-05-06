<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brief_submissions', function (Blueprint $table) {
            $table->string('brief_job_id', 26)->nullable()->after('submission_id')->index();
            $table->string('brief_status', 24)->default('queued')->after('preview_generated_at')->index();
            $table->string('brief_status_detail', 32)->nullable()->after('brief_status');
            $table->unsignedTinyInteger('brief_progress_percent')->default(0)->after('brief_status_detail');
            $table->unsignedInteger('brief_eta_seconds_remaining')->nullable()->after('brief_progress_percent');
            $table->timestamp('brief_started_at')->nullable()->after('brief_eta_seconds_remaining');
            $table->timestamp('brief_finished_at')->nullable()->after('brief_started_at');
            $table->timestamp('brief_last_heartbeat_at')->nullable()->after('brief_finished_at');
            $table->text('brief_last_error')->nullable()->after('brief_last_heartbeat_at');
            $table->string('published_token', 64)->nullable()->after('brief_last_error')->unique();
            $table->timestamp('completion_email_sent_at')->nullable()->after('published_token');
        });
    }

    public function down(): void
    {
        Schema::table('brief_submissions', function (Blueprint $table) {
            $table->dropColumn([
                'brief_job_id',
                'brief_status',
                'brief_status_detail',
                'brief_progress_percent',
                'brief_eta_seconds_remaining',
                'brief_started_at',
                'brief_finished_at',
                'brief_last_heartbeat_at',
                'brief_last_error',
                'published_token',
                'completion_email_sent_at',
            ]);
        });
    }
};
