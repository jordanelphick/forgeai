<?php

namespace App\Services\WebsiteGeneration;

class WebsiteSecurityScanService
{
    public function scan(array $artifactManifest): array
    {
        $buildPath = (string) ($artifactManifest['build_path'] ?? '');
        $buildIndex = $buildPath !== '' ? $buildPath . '/index.html' : '';
        $html = $buildIndex !== '' && is_file($buildIndex) ? (string) file_get_contents($buildIndex) : '';
        $lower = strtolower($html);

        $checks = [
            'forbidden_inline_eval_absent' => ! str_contains($lower, 'eval('),
            'forbidden_document_write_absent' => ! str_contains($lower, 'document.write('),
            'forbidden_env_leak_absent' => ! str_contains($lower, 'cursor_api_key')
                && ! str_contains($lower, 'aws_secret_access_key')
                && ! str_contains($lower, 'stripe_secret_key'),
        ];

        $failedChecks = array_keys(array_filter($checks, static fn (bool $passed): bool => $passed === false));

        return [
            'status' => $failedChecks === [] ? 'passed' : 'failed',
            'checks' => $checks,
            'failed_checks' => $failedChecks,
        ];
    }
}
