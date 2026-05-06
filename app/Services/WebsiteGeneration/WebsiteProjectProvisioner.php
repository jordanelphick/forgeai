<?php

namespace App\Services\WebsiteGeneration;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class WebsiteProjectProvisioner
{
    public function provision(string $submissionId, int $version, WebsiteArtifactPathResolver $pathResolver): array
    {
        $sourcePath = $pathResolver->sourcePath($submissionId, $version);
        File::ensureDirectoryExists($sourcePath);

        if (app()->environment('testing')) {
            return [
                'source_path' => $sourcePath,
                'laravel_bootstrapped' => false,
                'github_repository' => null,
            ];
        }

        $bootstrapLaravel = (bool) config('website_generation.bootstrap_laravel_project', true);
        if ($bootstrapLaravel) {
            $this->ensureLaravelBaseProject($sourcePath);
        }

        $repo = $this->createGithubRepositoryForSource($submissionId, $version, $sourcePath);

        return [
            'source_path' => $sourcePath,
            'laravel_bootstrapped' => $bootstrapLaravel,
            'github_repository' => $repo,
        ];
    }

    public function commitAndPushProvisionedRepository(string $sourcePath, string $commitMessage = 'Materialize generated website code'): void
    {
        if (app()->environment('testing')) {
            return;
        }

        if (! (bool) config('website_generation.auto_create_github_repo', false)) {
            return;
        }

        $gitPath = $this->resolveGitPath();
        if ($gitPath === '') {
            throw new \RuntimeException('Failed to push generated website updates: git binary not found in runtime PATH.');
        }

        $verifyWorktree = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' rev-parse --is-inside-work-tree', 15);
        if (! $verifyWorktree->successful() || trim($verifyWorktree->output()) !== 'true') {
            throw new \RuntimeException('Failed to push generated website updates: not a valid git worktree.');
        }

        $add = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' add .', 30);
        if (! $add->successful()) {
            throw new \RuntimeException('Failed to stage generated website updates: ' . trim($add->errorOutput() ?: $add->output()));
        }

        $commit = $this->runGitCommand(
            $sourcePath,
            escapeshellarg($gitPath) . " -c user.name='ForgeAI Bot' -c user.email='bot@forgeai.local' commit -m " . escapeshellarg($commitMessage),
            60
        );
        if (! $commit->successful() && ! str_contains(strtolower($commit->output() . $commit->errorOutput()), 'nothing to commit')) {
            throw new \RuntimeException('Failed to commit generated website updates: ' . trim($commit->errorOutput() ?: $commit->output()));
        }

        $remoteUrlResult = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' remote get-url forgeai-origin', 15);
        if (! $remoteUrlResult->successful()) {
            throw new \RuntimeException('Failed to resolve forgeai-origin remote URL for generated website push.');
        }

        $remoteUrl = trim($remoteUrlResult->output());
        $pushTarget = $this->buildRemoteUrlWithGithubToken($remoteUrl);
        if ($pushTarget === '') {
            throw new \RuntimeException('Failed to prepare authenticated remote URL for generated website push.');
        }

        $push = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' push -u ' . escapeshellarg($pushTarget) . ' main', 900);
        if (! $push->successful()) {
            throw new \RuntimeException('Failed to push generated website updates to GitHub: ' . trim($push->errorOutput() ?: $push->output()));
        }
    }

    public function syncGeneratedBranchToSource(string $sourcePath, string $branchName): void
    {
        if (app()->environment('testing')) {
            return;
        }

        $gitPath = $this->resolveGitPath();
        if ($gitPath === '') {
            throw new \RuntimeException('Failed to sync generated branch: git binary not found in runtime PATH.');
        }

        $branch = trim($branchName);
        if ($branch === '') {
            throw new \RuntimeException('Failed to sync generated branch: branch name is missing.');
        }

        $fetch = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' fetch forgeai-origin ' . escapeshellarg($branch), 180);
        if (! $fetch->successful()) {
            throw new \RuntimeException('Failed to fetch generated branch from GitHub: ' . trim($fetch->errorOutput() ?: $fetch->output()));
        }

        $checkout = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' checkout -B main FETCH_HEAD', 60);
        if (! $checkout->successful()) {
            throw new \RuntimeException('Failed to checkout generated branch into local main: ' . trim($checkout->errorOutput() ?: $checkout->output()));
        }

        $remoteUrlResult = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' remote get-url forgeai-origin', 15);
        if (! $remoteUrlResult->successful()) {
            throw new \RuntimeException('Failed to resolve forgeai-origin remote URL during sync.');
        }

        $remoteUrl = trim($remoteUrlResult->output());
        $pushTarget = $this->buildRemoteUrlWithGithubToken($remoteUrl);
        if ($pushTarget === '') {
            throw new \RuntimeException('Failed to prepare authenticated remote URL during sync.');
        }

        $push = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' push -u ' . escapeshellarg($pushTarget) . ' main', 900);
        if (! $push->successful()) {
            throw new \RuntimeException('Failed to push synced main branch to GitHub: ' . trim($push->errorOutput() ?: $push->output()));
        }
    }

    private function ensureLaravelBaseProject(string $sourcePath): void
    {
        if (is_file($sourcePath . '/artisan')) {
            return;
        }

        if (count((array) File::files($sourcePath)) > 0 || count((array) File::directories($sourcePath)) > 0) {
            return;
        }

        $composerPath = trim((string) Process::timeout(30)->run('command -v composer')->output());
        if ($composerPath === '') {
            throw new \RuntimeException('Failed to create Laravel base project: composer executable not found in PATH.');
        }

        $runtimeHome = $this->resolveRuntimeHomeDirectory();
        if ($runtimeHome === '') {
            throw new \RuntimeException('Failed to create Laravel base project: runtime HOME directory could not be resolved.');
        }

        $composerHome = $runtimeHome . '/.composer';
        File::ensureDirectoryExists($composerHome);

        $phpBinary = defined('PHP_BINARY') ? (string) PHP_BINARY : 'php';
        $result = Process::env([
            'HOME' => $runtimeHome,
            'COMPOSER_HOME' => $composerHome,
        ])->path($sourcePath)
            ->timeout(1200)
            ->run(
                escapeshellarg($phpBinary)
                . ' '
                . escapeshellarg($composerPath)
                . ' create-project laravel/laravel . --no-interaction'
            );
        if (! $result->successful()) {
            throw new \RuntimeException('Failed to create Laravel base project: ' . trim($result->errorOutput() ?: $result->output()));
        }
    }

    private function createGithubRepositoryForSource(string $submissionId, int $version, string $sourcePath): ?array
    {
        if (! (bool) config('website_generation.auto_create_github_repo', false)) {
            return null;
        }

        $ghPath = $this->resolveGhPath();
        if ($ghPath === '') {
            throw new \RuntimeException(
                'Failed to create GitHub repository: GitHub CLI (gh) is not installed or not available in PATH. '
                . 'Install gh and run `gh auth login`, or set WEBSITE_GENERATION_AUTO_CREATE_GITHUB_REPO=false and provide WEBSITE_GENERATION_CLOUD_REPO_URL.'
            );
        }

        $owner = trim((string) config('website_generation.github_owner', ''));
        if ($owner === '') {
            throw new \RuntimeException('GitHub repository creation enabled but WEBSITE_GENERATION_GITHUB_OWNER is not configured.');
        }

        $repositoryName = 'forgeai-' . strtolower($submissionId) . '-v' . max(1, $version);
        $visibility = (string) config('website_generation.github_visibility', 'private');
        $visibilityFlag = $visibility === 'public' ? '--public' : '--private';
        $fullName = $owner . '/' . $repositoryName;
        $this->ensureLocalGitInitialized($sourcePath);
        $this->removeRemoteIfPresent($sourcePath, 'origin');
        $this->removeRemoteIfPresent($sourcePath, 'forgeai-origin');

        $result = $this->runGhCommand(
            escapeshellarg($ghPath) . ' repo create '
            . escapeshellarg($fullName)
            . ' ' . $visibilityFlag
            . ' --source=. --remote=forgeai-origin --push',
            $sourcePath
        );

        if (! $result->successful()) {
            throw new \RuntimeException('Failed to create GitHub repository: ' . trim($result->errorOutput() ?: $result->output()));
        }

        return [
            'name' => $repositoryName,
            'full_name' => $fullName,
            'url' => 'https://github.com/' . $fullName,
            'visibility' => $visibility,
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

    private function ensureLocalGitInitialized(string $sourcePath): void
    {
        $gitPath = $this->resolveGitPath();
        if ($gitPath === '') {
            throw new \RuntimeException('Failed to initialize git repository for generated website source: git binary not found in runtime PATH.');
        }

        $init = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' init -b main', 60);
        if (! $init->successful()) {
            $fallbackInit = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' init', 60);
            if (! $fallbackInit->successful()) {
                throw new \RuntimeException('Failed to initialize git repository for generated website source: ' . trim($fallbackInit->errorOutput() ?: $fallbackInit->output()));
            }
            $checkout = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' checkout -B main', 30);
            if (! $checkout->successful()) {
                throw new \RuntimeException('Failed to checkout main branch for generated website source: ' . trim($checkout->errorOutput() ?: $checkout->output()));
            }
        }

        $verifyWorktree = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' rev-parse --is-inside-work-tree', 15);
        if (! $verifyWorktree->successful() || trim($verifyWorktree->output()) !== 'true') {
            if (is_dir($sourcePath . '/.git')) {
                File::deleteDirectory($sourcePath . '/.git');
                $repairInit = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' init', 60);
                if ($repairInit->successful()) {
                    $repairCheckout = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' checkout -B main', 30);
                    if ($repairCheckout->successful()) {
                        $verifyWorktree = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' rev-parse --is-inside-work-tree', 15);
                    }
                }
            }
        }

        if (! $verifyWorktree->successful() || trim($verifyWorktree->output()) !== 'true') {
            throw new \RuntimeException(
                'Failed to initialize git repository for generated website source: worktree verification failed. '
                . trim($verifyWorktree->errorOutput() ?: $verifyWorktree->output())
            );
        }

        $add = $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' add .', 30);
        if (! $add->successful()) {
            throw new \RuntimeException('Failed to stage generated website source files: ' . trim($add->errorOutput() ?: $add->output()));
        }

        $commit = $this->runGitCommand($sourcePath,
            escapeshellarg($gitPath) . " -c user.name='ForgeAI Bot' -c user.email='bot@forgeai.local' commit -m 'Initial generated website base'"
            , 60);
        if (! $commit->successful() && ! str_contains(strtolower($commit->output() . $commit->errorOutput()), 'nothing to commit')) {
            throw new \RuntimeException('Failed to commit generated website source before push.');
        }

    }

    private function removeRemoteIfPresent(string $sourcePath, string $remoteName): void
    {
        $gitPath = $this->resolveGitPath();
        if ($gitPath === '') {
            return;
        }

        $name = trim($remoteName);
        if ($name === '') {
            return;
        }

        $this->runGitCommand($sourcePath, escapeshellarg($gitPath) . ' remote remove ' . escapeshellarg($name), 20);
    }

    private function resolveGitPath(): string
    {
        $gitPath = trim((string) Process::timeout(20)->run('command -v git')->output());
        if ($gitPath !== '') {
            return $gitPath;
        }

        $candidates = [
            '/usr/bin/git',
            '/opt/homebrew/bin/git',
            '/usr/local/bin/git',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return '';
    }

    private function runGhCommand(string $command, string $workingDirectory)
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

        return Process::env($environment)
            ->path($workingDirectory)
            ->timeout(600)
            ->run($command);
    }

    private function runGitCommand(string $workingDirectory, string $command, int $timeoutSeconds)
    {
        $home = $this->resolveRuntimeHomeDirectory();
        $environment = [
            'GIT_CONFIG_NOSYSTEM' => '1',
            'GIT_CONFIG_GLOBAL' => '/dev/null',
            'GIT_TERMINAL_PROMPT' => '0',
        ];
        if ($home !== '') {
            $environment['HOME'] = $home;
        }

        return Process::env($environment)
            ->path($workingDirectory)
            ->timeout($timeoutSeconds)
            ->run($command);
    }

    private function buildRemoteUrlWithGithubToken(string $remoteUrl): string
    {
        if ($remoteUrl === '') {
            return '';
        }

        if (! str_starts_with($remoteUrl, 'https://github.com/')) {
            return $remoteUrl;
        }

        $ghPath = $this->resolveGhPath();
        if ($ghPath === '') {
            return $remoteUrl;
        }

        $tokenResult = $this->runGhCommand(escapeshellarg($ghPath) . ' auth token', base_path());
        if (! $tokenResult->successful()) {
            return $remoteUrl;
        }

        $token = trim($tokenResult->output());
        if ($token === '') {
            return $remoteUrl;
        }

        return 'https://x-access-token:' . rawurlencode($token) . '@' . substr($remoteUrl, strlen('https://'));
    }

    private function resolveRuntimeHomeDirectory(): string
    {
        $home = (string) (getenv('HOME') ?: '');
        if ($home !== '') {
            return rtrim($home, '/');
        }

        $configuredGhHome = trim((string) config('website_generation.gh_home', ''));
        if ($configuredGhHome !== '') {
            return rtrim($configuredGhHome, '/');
        }

        if (function_exists('posix_getuid') && function_exists('posix_getpwuid')) {
            $userInfo = posix_getpwuid(posix_getuid());
            $posixHome = is_array($userInfo) ? (string) ($userInfo['dir'] ?? '') : '';
            if ($posixHome !== '') {
                return rtrim($posixHome, '/');
            }
        }

        return '';
    }
}
