<?php

namespace App\Services\WebsiteIntelligence;

use Illuminate\Support\Facades\Http;

class WebsiteCrawlerService
{
    private const DEFAULT_MAX_DEPTH = 2;
    private const DEFAULT_MAX_PAGES = 8;
    private const DEFAULT_TIMEOUT_SECONDS = 10;
    private const DEFAULT_REQUEST_DELAY_MS = 900;
    private const ALLOWED_CONTENT_TYPES = ['text/html', 'application/xhtml+xml'];
    private const BLOCKER_SIGNATURES = [
        'your access to this site has been limited',
        'your access to this service has been limited',
        'block technical data',
        'block reason',
        'exceeded the maximum number of requests per minute for crawlers',
    ];

    public function crawl(string $rootUrl, array $options = []): array
    {
        $maxDepth = (int) ($options['max_depth'] ?? self::DEFAULT_MAX_DEPTH);
        $maxPages = (int) ($options['max_pages'] ?? self::DEFAULT_MAX_PAGES);
        $timeoutSeconds = (int) ($options['timeout_seconds'] ?? self::DEFAULT_TIMEOUT_SECONDS);
        $requestDelayMs = (int) ($options['request_delay_ms'] ?? self::DEFAULT_REQUEST_DELAY_MS);
        $progressCallback = $options['on_progress'] ?? null;
        $rootHost = parse_url($rootUrl, PHP_URL_HOST);

        if (! is_string($rootHost) || $rootHost === '') {
            return ['pages' => [], 'errors' => ['Invalid root URL host.']];
        }

        $visited = [];
        $queue = [['url' => $rootUrl, 'depth' => 0]];
        $pages = [];
        $errors = [];
        $telemetry = [
            'requests_attempted' => 0,
            'blocked_events' => 0,
            'cooldown_events' => 0,
            'total_cooldown_seconds' => 0,
            'rate_limited' => false,
            'pages_found_count' => 1,
            'pages_crawled_count' => 0,
        ];
        $requestCounter = 0;

        while ($queue !== [] && count($pages) < $maxPages) {
            $current = array_shift($queue);

            if (! is_array($current)) {
                continue;
            }

            $url = (string) ($current['url'] ?? '');
            $depth = (int) ($current['depth'] ?? 0);

            if ($url === '' || isset($visited[$url]) || $depth > $maxDepth) {
                continue;
            }

            $visited[$url] = true;
            $requestCounter++;
            $telemetry['requests_attempted']++;

            if ($requestCounter > 1) {
                usleep((int) (($requestDelayMs + random_int(120, 420)) * 1000));
            }

            try {
                $response = Http::timeout($timeoutSeconds)
                    ->accept('text/html,application/xhtml+xml')
                    ->get($url);
            } catch (\Throwable $exception) {
                $errors[] = 'Fetch failed for ' . $url . ': ' . $exception->getMessage();

                continue;
            }

            if (! $response->successful()) {
                $statusCode = $response->status();
                $responseBody = (string) $response->body();
                $isBlocked = $this->isBlockerResponse($statusCode, $responseBody);
                $message = 'Non-success status ' . $statusCode . ' for ' . $url;

                if ($isBlocked) {
                    $telemetry['blocked_events']++;
                    $telemetry['rate_limited'] = true;
                    $cooldownSeconds = min(180, 15 * (2 ** max(0, $telemetry['blocked_events'] - 1)));
                    $telemetry['cooldown_events']++;
                    $telemetry['total_cooldown_seconds'] += $cooldownSeconds;
                    $message .= ' (rate-limited/blocker detected; cooldown ' . $cooldownSeconds . 's)';
                    sleep($cooldownSeconds);
                }

                $errors[] = $message;
                if (is_callable($progressCallback)) {
                    $progressCallback([
                        'requests_attempted' => $telemetry['requests_attempted'],
                        'pages_found_count' => max($telemetry['pages_found_count'], count($queue) + count($pages) + 1),
                        'pages_crawled_count' => count($pages),
                        'blocked_events' => $telemetry['blocked_events'],
                        'cooldown_events' => $telemetry['cooldown_events'],
                        'total_cooldown_seconds' => $telemetry['total_cooldown_seconds'],
                    ]);
                }

                continue;
            }

            $contentType = strtolower((string) $response->header('Content-Type', ''));
            if (! $this->isAllowedContentType($contentType)) {
                continue;
            }

            $html = (string) $response->body();
            $title = $this->extractFirstMatch($html, '/<title[^>]*>(.*?)<\/title>/is');
            $metaDescription = $this->extractMetaDescription($html);
            $h1 = $this->extractTagTextValues($html, 'h1', 3);
            $canonical = $this->extractFirstMatch($html, '/<link[^>]+rel=["\']canonical["\'][^>]*href=["\'](.*?)["\'][^>]*>/is');
            $robots = $this->extractFirstMatch($html, '/<meta[^>]+name=["\']robots["\'][^>]*content=["\'](.*?)["\'][^>]*>/is')
                ?? $this->extractFirstMatch($html, '/<meta[^>]+content=["\'](.*?)["\'][^>]*name=["\']robots["\'][^>]*>/is');

            $pages[] = [
                'url' => $url,
                'depth' => $depth,
                'html' => $html,
                'title' => $title,
                'meta_description' => $metaDescription,
                'h1_headings' => $h1,
                'canonical' => $canonical,
                'robots' => $robots,
            ];
            $telemetry['pages_crawled_count'] = count($pages);

            if ($depth >= $maxDepth) {
                if (is_callable($progressCallback)) {
                    $progressCallback([
                        'requests_attempted' => $telemetry['requests_attempted'],
                        'pages_found_count' => max($telemetry['pages_found_count'], count($queue) + count($pages)),
                        'pages_crawled_count' => count($pages),
                        'blocked_events' => $telemetry['blocked_events'],
                        'cooldown_events' => $telemetry['cooldown_events'],
                        'total_cooldown_seconds' => $telemetry['total_cooldown_seconds'],
                    ]);
                }
                continue;
            }

            foreach ($this->extractSameDomainLinks($html, $url, $rootHost) as $discoveredUrl) {
                if (! isset($visited[$discoveredUrl])) {
                    $queue[] = ['url' => $discoveredUrl, 'depth' => $depth + 1];
                }
            }
            $telemetry['pages_found_count'] = max($telemetry['pages_found_count'], count($queue) + count($pages));

            if (is_callable($progressCallback)) {
                $progressCallback([
                    'requests_attempted' => $telemetry['requests_attempted'],
                    'pages_found_count' => $telemetry['pages_found_count'],
                    'pages_crawled_count' => count($pages),
                    'blocked_events' => $telemetry['blocked_events'],
                    'cooldown_events' => $telemetry['cooldown_events'],
                    'total_cooldown_seconds' => $telemetry['total_cooldown_seconds'],
                ]);
            }
        }

        return [
            'pages' => $pages,
            'errors' => $errors,
            'telemetry' => $telemetry,
        ];
    }

    private function isBlockerResponse(int $statusCode, string $body): bool
    {
        if (in_array($statusCode, [429, 503], true)) {
            return true;
        }

        $normalizedBody = strtolower($body);

        foreach (self::BLOCKER_SIGNATURES as $signature) {
            if (str_contains($normalizedBody, $signature)) {
                return true;
            }
        }

        return false;
    }

    private function isAllowedContentType(string $contentTypeHeader): bool
    {
        foreach (self::ALLOWED_CONTENT_TYPES as $allowedContentType) {
            if (str_contains($contentTypeHeader, $allowedContentType)) {
                return true;
            }
        }

        return false;
    }

    private function extractSameDomainLinks(string $html, string $baseUrl, string $rootHost): array
    {
        preg_match_all('/<a[^>]+href=["\']([^"\']+)["\']/i', $html, $matches);
        $links = [];

        foreach ($matches[1] ?? [] as $rawHref) {
            $href = trim((string) $rawHref);
            if ($href === '' || str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:')) {
                continue;
            }

            $absolute = $this->resolveUrl($baseUrl, $href);
            $host = parse_url($absolute, PHP_URL_HOST);

            if (! is_string($host) || strtolower($host) !== strtolower($rootHost)) {
                continue;
            }

            $links[] = $absolute;
        }

        return array_values(array_unique($links));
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

    private function extractFirstMatch(string $html, string $pattern): ?string
    {
        if (! preg_match($pattern, $html, $matches)) {
            return null;
        }

        $value = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($matches[1] ?? ''))));

        return $value !== '' ? $value : null;
    }

    private function extractMetaDescription(string $html): ?string
    {
        return $this->extractFirstMatch(
            $html,
            '/<meta[^>]+name=["\']description["\'][^>]*content=["\'](.*?)["\'][^>]*>/is'
        ) ?? $this->extractFirstMatch(
            $html,
            '/<meta[^>]+content=["\'](.*?)["\'][^>]*name=["\']description["\'][^>]*>/is'
        );
    }

    private function extractTagTextValues(string $html, string $tag, int $maxItems): array
    {
        $pattern = '/<' . preg_quote($tag, '/') . '[^>]*>(.*?)<\/' . preg_quote($tag, '/') . '>/is';
        preg_match_all($pattern, $html, $matches);
        $values = [];

        foreach ($matches[1] ?? [] as $rawValue) {
            $normalized = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $rawValue)));
            if ($normalized === '') {
                continue;
            }

            $values[] = $normalized;
            if (count($values) >= $maxItems) {
                break;
            }
        }

        return $values;
    }
}
