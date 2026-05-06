<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteIntelligenceService extends Model
{
    protected $fillable = [
        'website_intelligence_profile_id',
        'service_name',
        'service_slug',
        'service_description',
        'feature_bullets',
        'display_order',
        'source_url',
        'selector_path',
        'extraction_confidence',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'feature_bullets' => 'array',
            'extracted_at' => 'datetime',
        ];
    }
}
