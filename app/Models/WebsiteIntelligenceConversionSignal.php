<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteIntelligenceConversionSignal extends Model
{
    protected $table = 'website_intelligence_conversion_signals';

    protected $fillable = [
        'website_intelligence_profile_id',
        'website_intelligence_page_id',
        'signal_type',
        'signal_label',
        'signal_value',
        'signal_payload',
        'is_primary',
        'funnel_stage',
        'source_url',
        'selector_path',
        'extraction_confidence',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'signal_payload' => 'array',
            'is_primary' => 'boolean',
            'extracted_at' => 'datetime',
        ];
    }
}
