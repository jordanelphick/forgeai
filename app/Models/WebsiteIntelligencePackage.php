<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteIntelligencePackage extends Model
{
    protected $fillable = [
        'website_intelligence_profile_id',
        'package_name',
        'package_slug',
        'price_label',
        'billing_period',
        'currency_code',
        'package_description',
        'inclusions',
        'cta_label',
        'cta_url',
        'is_featured',
        'display_order',
        'source_url',
        'selector_path',
        'extraction_confidence',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'inclusions' => 'array',
            'is_featured' => 'boolean',
            'extracted_at' => 'datetime',
        ];
    }
}
