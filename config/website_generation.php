<?php

return [
    'artifact_root' => storage_path('generated-sites'),
    'default_runtime' => env('WEBSITE_GENERATION_RUNTIME', 'cloud'),
    'default_framework' => env('WEBSITE_GENERATION_FRAMEWORK', 'static-html'),
    'bootstrap_laravel_project' => (bool) env('WEBSITE_GENERATION_BOOTSTRAP_LARAVEL_PROJECT', true),
    'auto_create_github_repo' => (bool) env('WEBSITE_GENERATION_AUTO_CREATE_GITHUB_REPO', false),
    'github_owner' => env('WEBSITE_GENERATION_GITHUB_OWNER'),
    'github_visibility' => env('WEBSITE_GENERATION_GITHUB_VISIBILITY', 'private'),
    'gh_home' => env('WEBSITE_GENERATION_GH_HOME'),
    'gh_config_dir' => env('WEBSITE_GENERATION_GH_CONFIG_DIR'),
    'cursor_api_key' => env('WEBSITE_GENERATION_CURSOR_API_KEY', env('CURSOR_API_KEY')),
    'agent_model' => env('WEBSITE_GENERATION_AGENT_MODEL', 'auto'),
    'cloud_repo_url' => env('WEBSITE_GENERATION_CLOUD_REPO_URL'),
    'cloud_base_branch' => env('WEBSITE_GENERATION_CLOUD_BASE_BRANCH', 'main'),
    'queue_name' => env('WEBSITE_GENERATION_QUEUE', 'website-generation'),
    'max_concurrent_runs' => (int) env('WEBSITE_GENERATION_MAX_CONCURRENT_RUNS', 2),
    'daily_run_budget' => (int) env('WEBSITE_GENERATION_DAILY_RUN_BUDGET', 25),
];
