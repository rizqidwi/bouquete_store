<?php
declare(strict_types=1);

return [
    'version'       => '1.4.0',
    'release_date'  => '2026-12-27',
    'channel'       => getenv('APP_ENV') ?: 'production',
    'github_repo'   => getenv('APP_GITHUB_REPO') ?: 'rizqidwi/bouquete_store',
    'github_branch' => getenv('APP_GITHUB_BRANCH') ?: 'main',
];
