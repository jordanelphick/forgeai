<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BriefJob extends Model
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_RUNNING = 'running';
    public const STATUS_COOLDOWN = 'cooldown';
    public const STATUS_ANALYZING = 'analyzing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'job_id',
        'submission_id',
        'target_url',
        'status',
        'status_detail',
        'pages_discovered_count',
        'pages_fetched_count',
        'pages_blocked_count',
        'pages_retried_count',
        'pages_analyzed_count',
        'progress_percent',
        'eta_seconds_remaining',
        'eta_confidence',
        'started_at',
        'cooldown_until',
        'last_heartbeat_at',
        'finished_at',
        'last_error',
        'completion_email_sent_at',
        'completion_email_state',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'cooldown_until' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'finished_at' => 'datetime',
            'completion_email_sent_at' => 'datetime',
        ];
    }
}
