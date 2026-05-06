<?php

namespace App\Services\WebsiteGeneration;

class WebsiteArtifactPathResolver
{
    public function rootPath(string $submissionId, int $version): string
    {
        $safeSubmissionId = trim($submissionId);
        $safeVersion = max(1, $version);

        return storage_path('generated-sites/' . $safeSubmissionId . '/v' . $safeVersion);
    }

    public function sourcePath(string $submissionId, int $version): string
    {
        return $this->rootPath($submissionId, $version) . '/source';
    }

    public function buildPath(string $submissionId, int $version): string
    {
        return $this->rootPath($submissionId, $version) . '/build';
    }

    public function manifestPath(string $submissionId, int $version): string
    {
        return $this->rootPath($submissionId, $version) . '/artifact-manifest.json';
    }
}
