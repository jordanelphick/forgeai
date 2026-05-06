<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteGenerationRun extends Model
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'run_id',
        'submission_id',
        'version',
        'status',
        'build_spec_payload',
        'agent_topology',
        'agent_run_refs',
        'artifact_manifest',
        'artifact_root_path',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'build_spec_payload' => 'array',
            'agent_topology' => 'array',
            'agent_run_refs' => 'array',
            'artifact_manifest' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
