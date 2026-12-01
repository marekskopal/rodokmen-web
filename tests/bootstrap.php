<?php

declare(strict_types=1);

use Rodokmen\Site\Tests\Support\Fixture;

require __DIR__ . '/../vendor/autoload.php';

// Deterministic environment: real variables win over site/.env (Config::loadDotEnv), so the suite never
// sees the production password hash, secret or data. Data and cache directories are set per test.
$testEnv = [
	// Password "tajne-heslo" (password_hash with a low cost keeps the suite fast).
	'SITE_PASSWORD_HASH' => password_hash('tajne-heslo', PASSWORD_BCRYPT, ['cost' => 4]),
	'SITE_SECRET' => 'test-secret-test-secret-test-secret-0123',
	'SITE_DEFAULT_PERSON' => '',
	'SITE_TRUST_PROXY' => '0',
	'SITE_TRUSTED_PROXIES' => '',
	'SITE_LOGIN_DAYS' => '30',
	'SITE_FORCE_HTTPS' => '0',
	'SITE_SYNC_TOKEN' => '',
	'SITE_SEARCH_HINT' => '',
	// Share links of the suite never land in var/shares of the checkout.
	'SITE_SHARE_DIR' => sys_get_temp_dir() . '/rodokmen-test-shares-' . getmypid(),
	// The news history of the suite never lands in var/news of the checkout either.
	'SITE_NEWS_DIR' => sys_get_temp_dir() . '/rodokmen-test-news-' . getmypid(),
	// Logs of the suite go to a temporary folder, never into log/ of the checkout.
	'SITE_LOG_DIR' => sys_get_temp_dir() . '/rodokmen-test-log-' . getmypid(),
	'SITE_LOG_LEVEL' => 'production',
	'SITE_LOG_STDERR' => '0',
];
foreach ($testEnv as $name => $value) {
	putenv($name . '=' . $value);
}

// The suite's news history is written by every page test that renders the home page: nothing of it is left behind.
register_shutdown_function(static function () use ($testEnv): void {
	Fixture::removeDir($testEnv['SITE_NEWS_DIR']);
});
