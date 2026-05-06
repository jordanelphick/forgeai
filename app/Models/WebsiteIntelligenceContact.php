<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteIntelligenceContact extends Model
{
    protected $fillable = [
        'website_intelligence_profile_id',
        'contact_type',
        'contact_label',
        'contact_value',
        'normalized_value',
        'source_url',
        'selector_path',
        'extraction_confidence',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'extracted_at' => 'datetime',
        ];
    }
}
