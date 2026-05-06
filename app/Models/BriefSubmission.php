<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BriefSubmission extends Model
{
    protected $fillable = [
        'submission_id',
        'brief_job_id',
        'business_name',
        'client_email',
        'industry',
        'website_url',
        'generation_mode',
        'generation_note',
        'intake_payload',
        'brief_payload',
        'preview_payload',
        'preview_generated_at',
        'iteration_payload',
        'iteration_generated_at',
        'website_build_spec',
        'website_generation_status',
        'website_generation_version',
        'website_artifact_path',
        'website_artifact_manifest',
        'website_preview_url',
        'website_generation_last_error',
        'website_generation_started_at',
        'website_generation_finished_at',
        'brief_status',
        'brief_status_detail',
        'brief_progress_percent',
        'brief_eta_seconds_remaining',
        'brief_eta_confidence',
        'brief_started_at',
        'brief_finished_at',
        'brief_last_heartbeat_at',
        'brief_last_error',
        'published_token',
        'completion_email_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'intake_payload' => 'array',
            'brief_payload' => 'array',
            'preview_payload' => 'array',
            'preview_generated_at' => 'datetime',
            'iteration_payload' => 'array',
            'iteration_generated_at' => 'datetime',
            'website_build_spec' => 'array',
            'website_artifact_manifest' => 'array',
            'website_generation_started_at' => 'datetime',
            'website_generation_finished_at' => 'datetime',
            'brief_started_at' => 'datetime',
            'brief_finished_at' => 'datetime',
            'brief_last_heartbeat_at' => 'datetime',
            'completion_email_sent_at' => 'datetime',
        ];
    }
}
