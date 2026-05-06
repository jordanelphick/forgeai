<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebsiteIntelligenceProfile extends Model
{
    protected $fillable = [
        'profile_id',
        'source_url',
        'source_domain',
        'project_name',
        'crawl_status',
        'max_crawl_depth',
        'pages_crawled',
        'assets_discovered',
        'coverage_summary',
        'brand_voice_traits',
        'messaging_pillars',
        'taglines',
        'value_props',
        'usp_statements',
        'design_system_profile',
        'content_architecture_profile',
        'change_tracking_summary',
        'profile_contract_version',
        'crawled_at',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'coverage_summary' => 'array',
            'brand_voice_traits' => 'array',
            'messaging_pillars' => 'array',
            'taglines' => 'array',
            'value_props' => 'array',
            'usp_statements' => 'array',
            'design_system_profile' => 'array',
            'content_architecture_profile' => 'array',
            'change_tracking_summary' => 'array',
            'crawled_at' => 'datetime',
            'extracted_at' => 'datetime',
        ];
    }

    public function pages(): HasMany
    {
        return $this->hasMany(WebsiteIntelligencePage::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(WebsiteIntelligenceAsset::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(WebsiteIntelligenceContact::class);
    }

    public function teamMembers(): HasMany
    {
        return $this->hasMany(WebsiteIntelligenceTeamMember::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(WebsiteIntelligenceService::class);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(WebsiteIntelligencePackage::class);
    }

    public function navigationMaps(): HasMany
    {
        return $this->hasMany(WebsiteIntelligenceNavigationMap::class);
    }

    public function seoSignals(): HasMany
    {
        return $this->hasMany(WebsiteIntelligenceSeoSignal::class);
    }

    public function conversionSignals(): HasMany
    {
        return $this->hasMany(WebsiteIntelligenceConversionSignal::class);
    }

    public function technicalSignals(): HasMany
    {
        return $this->hasMany(WebsiteIntelligenceTechnicalSignal::class);
    }

    public function complianceSignals(): HasMany
    {
        return $this->hasMany(WebsiteIntelligenceComplianceSignal::class);
    }

    public function changeLogs(): HasMany
    {
        return $this->hasMany(WebsiteIntelligenceChangeLog::class);
    }
}
