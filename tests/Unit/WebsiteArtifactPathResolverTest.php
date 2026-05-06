<?php

namespace Tests\Unit;

use App\Services\WebsiteGeneration\WebsiteArtifactPathResolver;
use Tests\TestCase;

class WebsiteArtifactPathResolverTest extends TestCase
{
    public function test_resolver_returns_deterministic_paths(): void
    {
        $resolver = new WebsiteArtifactPathResolver();

        $root = $resolver->rootPath('01JSUBMISSIONABC', 3);
        $source = $resolver->sourcePath('01JSUBMISSIONABC', 3);
        $build = $resolver->buildPath('01JSUBMISSIONABC', 3);
        $manifest = $resolver->manifestPath('01JSUBMISSIONABC', 3);

        $this->assertStringEndsWith('generated-sites/01JSUBMISSIONABC/v3', $root);
        $this->assertStringEndsWith('generated-sites/01JSUBMISSIONABC/v3/source', $source);
        $this->assertStringEndsWith('generated-sites/01JSUBMISSIONABC/v3/build', $build);
        $this->assertStringEndsWith('generated-sites/01JSUBMISSIONABC/v3/artifact-manifest.json', $manifest);
    }
}
