<?php

namespace App\Support\WebsiteIntelligence;

final class ExtractionMetadata
{
    public const CONFIDENCE_LOW = 30;
    public const CONFIDENCE_MEDIUM = 60;
    public const CONFIDENCE_HIGH = 85;
    public const CONFIDENCE_VERIFIED = 100;

    public const SOURCE_TYPE_DOM = 'dom';
    public const SOURCE_TYPE_JSON_LD = 'json_ld';
    public const SOURCE_TYPE_META = 'meta';
    public const SOURCE_TYPE_NAVIGATION = 'navigation';
    public const SOURCE_TYPE_VISUAL_ANALYSIS = 'visual_analysis';

    /**
     * @return array<int, int>
     */
    public static function confidenceLevels(): array
    {
        return [
            self::CONFIDENCE_LOW,
            self::CONFIDENCE_MEDIUM,
            self::CONFIDENCE_HIGH,
            self::CONFIDENCE_VERIFIED,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function sourceTypes(): array
    {
        return [
            self::SOURCE_TYPE_DOM,
            self::SOURCE_TYPE_JSON_LD,
            self::SOURCE_TYPE_META,
            self::SOURCE_TYPE_NAVIGATION,
            self::SOURCE_TYPE_VISUAL_ANALYSIS,
        ];
    }
}
