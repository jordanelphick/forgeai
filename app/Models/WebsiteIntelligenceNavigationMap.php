<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteIntelligenceNavigationMap extends Model
{
    protected $table = 'website_intelligence_navigation_maps';

    protected $fillable = [
        'website_intelligence_profile_id',
        'section_type',
        'label',
        'from_url',
        'to_url',
        'click_depth',
        'is_orphan_page',
        'is_external',
        'navigation_metadata',
        'source_url',
        'selector_path',
        'extraction_confidence',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'is_orphan_page' => 'boolean',
            'is_external' => 'boolean',
            'navigation_metadata' => 'array',
            'extracted_at' => 'datetime',
        ];
    }
}
