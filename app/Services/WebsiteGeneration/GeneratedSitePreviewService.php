<?php

namespace App\Services\WebsiteGeneration;

use Illuminate\Support\Facades\File;

class GeneratedSitePreviewService
{
    public function getVersionHtml(string $submissionId, int $version, WebsiteArtifactPathResolver $resolver): ?string
    {
        $path = $resolver->sourcePath($submissionId, $version) . '/public/index.html';

        if (! File::exists($path)) {
            return null;
        }

        return File::get($path);
    }
}
