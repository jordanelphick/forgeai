<?php

namespace App\Services\WebsiteGeneration;

class WebsiteQualityGateService
{
    public function evaluate(array $artifactManifest): array
    {
        $buildPath = (string) ($artifactManifest['build_path'] ?? '');
        $sourcePath = (string) ($artifactManifest['source_path'] ?? '');
        $buildIndex = $buildPath !== '' ? $buildPath . '/index.html' : '';
        $sourceIndex = $sourcePath !== '' ? $sourcePath . '/index.html' : '';
        $sourcePublicIndex = $sourcePath !== '' ? $sourcePath . '/public/index.html' : '';
        $previewIndex = is_file($sourcePublicIndex) ? $sourcePublicIndex : $buildIndex;
        $files = is_array($artifactManifest['files'] ?? null) ? (array) $artifactManifest['files'] : [];
        $expectsLaravelPublicIndex = in_array('source/public/index.html', $files, true);

        $checks = [
            'source_index_exists' => is_file($sourceIndex),
            'source_public_index_exists' => $expectsLaravelPublicIndex ? is_file($sourcePublicIndex) : true,
            'build_index_exists' => is_file($buildIndex),
            'artifact_files_listed' => count($files) >= 2,
            'preview_index_non_empty' => $previewIndex !== '' && is_file($previewIndex) && filesize($previewIndex) > 0,
        ];

        $html = $previewIndex !== '' && is_file($previewIndex) ? (string) file_get_contents($previewIndex) : '';
        $checks['homepage_contains_h1'] = str_contains(strtolower($html), '<h1');
        $checks['homepage_contains_cta'] = str_contains(strtolower($html), 'btn-primary')
            || str_contains(strtolower($html), 'get started')
            || str_contains(strtolower($html), 'book');

        $failedChecks = array_keys(array_filter($checks, static fn (bool $passed): bool => $passed === false));

        return [
            'status' => $failedChecks === [] ? 'passed' : 'failed',
            'checks' => $checks,
            'failed_checks' => $failedChecks,
        ];
    }
}
