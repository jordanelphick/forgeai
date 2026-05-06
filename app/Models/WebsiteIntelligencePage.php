<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteIntelligencePage extends Model
{
    protected $fillable = [
        'website_intelligence_profile_id',
        'page_url',
        'url_path',
        'page_title',
        'meta_description',
        'h1_heading',
        'page_type',
        'crawl_depth',
        'is_primary_navigation',
        'design_tokens',
        'content_snapshot',
        'source_url',
        'selector_path',
        'extraction_confidence',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'is_primary_navigation' => 'boolean',
            'design_tokens' => 'array',
            'extracted_at' => 'datetime',
        ];
    }
}
