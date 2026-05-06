<?php

namespace App\Services\WebsiteIntelligence;

class WebsiteAssetCatalogService
{
    public function extract(array $pages): array
    {
        $assets = [];
        $linkMap = [];
        $navigationMap = [];

        foreach ($pages as $page) {
            $url = (string) ($page['url'] ?? '');
            $html = (string) ($page['html'] ?? '');

            preg_match_all('/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $html, $imageMatches);
            foreach ($imageMatches[1] ?? [] as $rawSource) {
                $assetUrl = $this->resolveUrl($url, (string) $rawSource);
                $isLogo = preg_match('/logo/i', $assetUrl) === 1;

                $assets[] = [
                    'asset_url' => $assetUrl,
                    'asset_type' => 'image',
                    'mime_type' => null,
                    'size_bytes' => null,
                    'width_px' => null,
                    'height_px' => null,
                    'is_logo' => $isLogo,
                    'usage_context' => $isLogo ? 'branding' : 'content',
                    'asset_purpose' => $isLogo ? 'logo' : null,
                    'source_url' => $url,
                    'selector_path' => null,
                    'extraction_confidence' => $isLogo ? 85 : 60,
                ];
            }

            preg_match_all('/<a[^>]+href=["\']([^"\']+)["\']/i', $html, $linkMatches);
            foreach ($linkMatches[1] ?? [] as $rawHref) {
                $href = (string) $rawHref;
                if ($href === '' || str_starts_with($href, '#')) {
                    continue;
                }

                $absolute = $this->resolveUrl($url, $href);
                $linkMap[] = [
                    'from' => $url,
                    'to' => $absolute,
                    'is_external' => $this->isExternal($url, $absolute),
                ];
                $navigationMap[] = [
                    'section_type' => $this->inferNavigationSection($html),
                    'label' => null,
                    'from_url' => $url,
                    'to_url' => $absolute,
                    'click_depth' => (int) ($page['depth'] ?? 0) + 1,
                    'is_orphan_page' => false,
                    'is_external' => $this->isExternal($url, $absolute),
                    'navigation_metadata' => ['discovered_from' => 'anchor'],
                    'source_url' => $url,
                    'selector_path' => null,
                    'extraction_confidence' => 60,
                ];
            }
        }

        return [
            'assets' => $this->uniqueAssets($assets),
            'link_map' => $this->uniqueLinks($linkMap),
            'navigation_map' => $this->uniqueNavigationMap($navigationMap),
        ];
    }

    private function resolveUrl(string $baseUrl, string $href): string
    {
        if (preg_match('/^https?:\/\//i', $href)) {
            return $href;
        }

        if (str_starts_with($href, '//')) {
            $scheme = parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https';

            return $scheme . ':' . $href;
        }

        $baseParts = parse_url($baseUrl);
        $scheme = (string) ($baseParts['scheme'] ?? 'https');
        $host = (string) ($baseParts['host'] ?? '');
        $port = isset($baseParts['port']) ? ':' . $baseParts['port'] : '';

        if (str_starts_with($href, '/')) {
            return $scheme . '://' . $host . $port . $href;
        }

        $basePath = (string) ($baseParts['path'] ?? '/');
        $baseDirectory = rtrim(str_replace('\\', '/', dirname($basePath)), '/');
        if ($baseDirectory === '') {
            $baseDirectory = '/';
        }

        return $scheme . '://' . $host . $port . rtrim($baseDirectory, '/') . '/' . ltrim($href, '/');
    }

    private function isExternal(string $fromUrl, string $toUrl): bool
    {
        $fromHost = strtolower((string) parse_url($fromUrl, PHP_URL_HOST));
        $toHost = strtolower((string) parse_url($toUrl, PHP_URL_HOST));

        return $fromHost !== '' && $toHost !== '' && $fromHost !== $toHost;
    }

    private function uniqueAssets(array $assets): array
    {
        $seen = [];
        $unique = [];

        foreach ($assets as $asset) {
            $key = strtolower((string) ($asset['asset_url'] ?? ''));
            if ($key === '' || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $unique[] = $asset;
        }

        return $unique;
    }

    private function uniqueLinks(array $links): array
    {
        $seen = [];
        $unique = [];

        foreach ($links as $link) {
            $key = strtolower((string) ($link['from'] ?? '')) . '|' . strtolower((string) ($link['to'] ?? ''));
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $unique[] = $link;
        }

        return $unique;
    }

    private function uniqueNavigationMap(array $links): array
    {
        $seen = [];
        $unique = [];

        foreach ($links as $link) {
            $key = strtolower((string) ($link['from_url'] ?? '')) . '|' . strtolower((string) ($link['to_url'] ?? ''));
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $unique[] = $link;
        }

        return $unique;
    }

    private function inferNavigationSection(string $html): string
    {
        if (preg_match('/<header\b/i', $html) === 1 || preg_match('/<nav\b/i', $html) === 1) {
            return 'header';
        }

        if (preg_match('/<footer\b/i', $html) === 1) {
            return 'footer';
        }

        return 'content';
    }
}
