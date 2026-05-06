<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteIntelligenceTeamMember extends Model
{
    protected $fillable = [
        'website_intelligence_profile_id',
        'full_name',
        'role_title',
        'bio',
        'profile_image_url',
        'email',
        'phone',
        'linkedin_url',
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
