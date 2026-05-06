<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteIntelligenceChangeLog extends Model
{
    protected $table = 'website_intelligence_change_log';

    protected $fillable = [
        'website_intelligence_profile_id',
        'website_intelligence_page_id',
        'change_type',
        'change_severity',
        'content_hash',
        'change_payload',
        'snapshot_version',
        'first_seen_at',
        'last_seen_at',
        'source_url',
        'extraction_confidence',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'change_payload' => 'array',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'extracted_at' => 'datetime',
        ];
    }
}
