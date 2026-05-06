<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteIntelligenceComplianceSignal extends Model
{
    protected $table = 'website_intelligence_compliance_signals';

    protected $fillable = [
        'website_intelligence_profile_id',
        'website_intelligence_page_id',
        'signal_type',
        'signal_key',
        'signal_value',
        'signal_payload',
        'is_present',
        'source_url',
        'selector_path',
        'extraction_confidence',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'signal_payload' => 'array',
            'is_present' => 'boolean',
            'extracted_at' => 'datetime',
        ];
    }
}
