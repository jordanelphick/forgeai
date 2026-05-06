<?php

namespace App\Services\WebsiteGeneration;

use Illuminate\Support\Facades\Process;

class WebsiteGenerationReadinessService
{
    public function evaluate(): array
    {
        if (app()->environment('testing')) {
            return [
                'ready' => true,
                'checks' => [
                    ['key' => 'testing_environment', 'label' => 'Testing Environment', 'passed' => true, 'detail' => 'Readiness shell checks skipped in tests.'],
                ],
            ];
        }

        $checks = [];
        $checks[] = $this->checkPhpBinary();
        $checks[] = $this->checkComposerBinary();
        $checks[] = $this->checkCursorApiKey();
        $checks[] = $this->checkCloudRepoUrl();
        $checks[] = $this->checkCursorSdkSqliteBinding();
        $checks[] = $this->checkGithubProvisioningReadiness();

        $failed = array_filter($checks, static fn (array $check): bool => ($check['passed'] ?? false) === false);

        return [
            'ready' => $failed === [],
            'checks' => $checks,
        ];
    }

    private function checkPhpBinary(): array
    {
        $phpBinary = defined('PHP_BINARY') ? trim((string) PHP_BINARY) : '';
        $exists = $phpBinary !== '' && is_file($phpBinary);

        return [
            'key' => 'php_binary',
            'label' => 'PHP Runtime',
            'passed' => $exists,
            'detail' => $exists ? $phpBinary : 'PHP binary unavailable for generation subprocesses.',
        ];
    }

    private function checkComposerBinary(): array
    {
        $composerPath = trim((string) Process::timeout(20)->run('command -v composer')->output());
        $passed = $composerPath !== '';

        return [
            'key' => 'composer_binary',
            'label' => 'Composer',
            'passed' => $passed,
            'detail' => $passed ? $composerPath : 'Composer not found in PATH.',
        ];
    }

    private function checkCursorApiKey(): array
    {
        $apiKey = trim((string) config('website_generation.cursor_api_key', config('services.cursor_cloud_agent.api_key', '')));
        $passed = $apiKey !== '';

        return [
            'key' => 'cursor_api_key',
            'label' => 'Cursor API Key',
            'passed' => $passed,
            'detail' => $passed ? 'Configured' : 'CURSOR_API_KEY or WEBSITE_GENERATION_CURSOR_API_KEY is not configured.',
        ];
    }

    private function checkCloudRepoUrl(): array
    {
        $repoUrl = trim((string) config('website_generation.cloud_repo_url', ''));
        $passed = $repoUrl !== '' || (bool) config('website_generation.auto_create_github_repo', false);

        return [
            'key' => 'cloud_repo_url',
            'label' => 'Cloud Repo URL',
            'passed' => $passed,
            'detail' => $passed
                ? ($repoUrl !== '' ? $repoUrl : 'Will be provisioned per submission repository.')
                : 'WEBSITE_GENERATION_CLOUD_REPO_URL is not configured.',
        ];
    }

    private function checkCursorSdkSqliteBinding(): array
    {
        $command = "node -e \"try { require('sqlite3'); process.exit(0); } catch (e) { process.exit(1); }\"";
        $result = Process::path(base_path())->timeout(30)->run($command);
        $passed = $result->successful();

        if (! $passed) {
            $rebuild = Process::env([
                'npm_config_ignore_scripts' => 'false',
            ])->path(base_path())->timeout(180)->run('npm rebuild sqlite3 --build-from-source --ignore-scripts=false');
            if ($rebuild->successful()) {
                $result = Process::path(base_path())->timeout(30)->run($command);
                $passed = $result->successful();
            }
        }

        return [
            'key' => 'cursor_sdk_sqlite_binding',
            'label' => 'Cursor SDK Native Binding',
            'passed' => $passed,
            'detail' => $passed
                ? 'sqlite3 native binding available.'
                : 'sqlite3 native binding missing for current Node runtime. Run `npm rebuild sqlite3` in project root.',
        ];
    }

    private function checkGithubProvisioningReadiness(): array
    {
        $enabled = (bool) config('website_generation.auto_create_github_repo', false);
        if (! $enabled) {
            return [
                'key' => 'github_repo_provisioning',
                'label' => 'GitHub Repo Auto-Provision',
                'passed' => true,
                'detail' => 'Disabled (using configured cloud repo URL path).',
            ];
        }

        $owner = trim((string) config('website_generation.github_owner', ''));
        if ($owner === '') {
            return [
                'key' => 'github_repo_provisioning',
                'label' => 'GitHub Repo Auto-Provision',
                'passed' => false,
                'detail' => 'WEBSITE_GENERATION_GITHUB_OWNER is not configured.',
            ];
        }

        $ghPath = $this->resolveGhPath();
        if ($ghPath === '') {
            return [
                'key' => 'github_repo_provisioning',
                'label' => 'GitHub Repo Auto-Provision',
                'passed' => false,
                'detail' => 'GitHub CLI (gh) is not available. Install it or set WEBSITE_GENERATION_AUTO_CREATE_GITHUB_REPO=false and provide WEBSITE_GENERATION_CLOUD_REPO_URL.',
            ];
        }

        $token = trim((string) (env('GH_TOKEN') ?: env('GITHUB_TOKEN') ?: ''));
        if ($token !== '') {
            return [
                'key' => 'github_repo_provisioning',
                'label' => 'GitHub Repo Auto-Provision',
                'passed' => true,
                'detail' => 'Enabled for owner ' . $owner . ' using GH_TOKEN/GITHUB_TOKEN.',
            ];
        }

        $auth = $this->runGhCommand($ghPath . ' auth status');
        $passed = $auth->successful();

        return [
            'key' => 'github_repo_provisioning',
            'label' => 'GitHub Repo Auto-Provision',
            'passed' => $passed,
            'detail' => $passed
                ? 'Enabled for owner ' . $owner . '.'
                : 'gh auth status failed for Laravel runtime. Set WEBSITE_GENERATION_GH_HOME and WEBSITE_GENERATION_GH_CONFIG_DIR to your user profile, or provide GH_TOKEN.',
        ];
    }

    private function resolveGhPath(): string
    {
        $ghPath = trim((string) Process::timeout(20)->run('command -v gh')->output());
        if ($ghPath !== '') {
            return $ghPath;
        }

        $candidates = [
            '/opt/homebrew/bin/gh',
            '/usr/local/bin/gh',
            '/usr/bin/gh',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return '';
    }

    private function runGhCommand(string $command)
    {
        $environment = [];
        $ghHome = trim((string) config('website_generation.gh_home', ''));
        $ghConfigDir = trim((string) config('website_generation.gh_config_dir', ''));
        if ($ghHome === '') {
            $ghHome = (string) (getenv('HOME') ?: '');
        }
        if ($ghHome === '' && function_exists('posix_getuid') && function_exists('posix_getpwuid')) {
            $userInfo = posix_getpwuid(posix_getuid());
            $ghHome = is_array($userInfo) ? (string) ($userInfo['dir'] ?? '') : '';
        }

        if ($ghHome !== '') {
            $environment['HOME'] = $ghHome;
        }

        if ($ghConfigDir !== '') {
            $environment['GH_CONFIG_DIR'] = $ghConfigDir;
        }

        return Process::env($environment)->timeout(30)->run($command);
    }
}
