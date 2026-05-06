<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteIntelligenceAsset extends Model
{
    protected $fillable = [
        'website_intelligence_profile_id',
        'website_intelligence_page_id',
        'asset_url',
        'asset_type',
        'mime_type',
        'size_bytes',
        'width_px',
        'height_px',
        'is_logo',
        'usage_context',
        'asset_purpose',
        'source_url',
        'selector_path',
        'extraction_confidence',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'is_logo' => 'boolean',
            'extracted_at' => 'datetime',
        ];
    }
}
