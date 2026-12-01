<?php

declare(strict_types=1);

/**
 * Writes the demo family tree (tests/Support/DemoFamily.php) as an exported data folder, for trying the website
 * and for the README screenshots: php bin/demo-data.php [folder, default var/demo] [news folder]. Needs the dev
 * dependencies. With a news folder it also writes a news history in which the last upload added the earliest
 * ancestors and documented two more (/novinky).
 */

use Psr\Log\NullLogger;
use Rodokmen\Site\Config;
use Rodokmen\Site\Data\Model\Evidence;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\SiteDataLoader;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\News\News;
use Rodokmen\Site\News\NewsIndex;
use Rodokmen\Site\News\NewsStore;
use Rodokmen\Site\Tests\Support\DemoFamily;
use Rodokmen\Site\Tests\Support\DemoRecords;

require dirname(__DIR__) . '/vendor/autoload.php';

$dir = rtrim($argv[1] ?? dirname(__DIR__) . '/var/demo', '/');

$fail = static function (string $message): never {
	fwrite(STDERR, $message . PHP_EOL);
	exit(1);
};
$folder = static function (string $file) use ($dir, $fail): string {
	$path = $dir . '/' . $file;
	if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0775, true)) {
		$fail('Cannot create ' . dirname($path));
	}

	return $path;
};

$files = ['site.json' => json_encode(DemoFamily::siteData(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)];
foreach (DemoFamily::notes() as $name => $text) {
	$files['md/' . $name . '.md'] = $text . "\n";
}
foreach ($files as $file => $content) {
	if (file_put_contents($folder($file), $content) !== strlen($content)) {
		$fail('Cannot write ' . $dir . '/' . $file);
	}
}
foreach (DemoRecords::Scans as $key) {
	foreach (['img', 'full'] as $size) {
		$file = $size . '/' . $key . '.jpg';
		if (!copy(DemoRecords::ImageDir . '/' . $file, $folder($file))) {
			$fail('Cannot copy ' . $file . ' to ' . $dir);
		}
	}
}

echo 'Demo data written to ' . $dir . PHP_EOL;

$newsDir = isset($argv[2]) ? rtrim($argv[2], '/') : null;
if ($newsDir === null) {
	exit(0);
}

foreach (['news.json', 'snapshot.json'] as $file) {
	if (is_file($newsDir . '/' . $file) && !unlink($newsDir . '/' . $file)) {
		$fail('Cannot remove ' . $newsDir . '/' . $file);
	}
}

$cacheDir = sys_get_temp_dir() . '/rodokmen-demo-cache-' . bin2hex(random_bytes(4));
$config = new Config(
	rootDir: dirname(__DIR__),
	dataDir: $dir,
	cacheDir: $cacheDir,
	passwordHash: '',
	secret: '',
	defaultPerson: null,
	trustedProxies: [],
	loginDays: 30,
	forceHttps: false,
	newsDir: $newsDir,
);
$repository = new Repository($config, new SiteDataLoader($config));
$store = new NewsStore($config);
$current = new News($repository, new Stories($repository), $store, new NullLogger())->index();

// The data as they were before the last upload: without the three earliest ancestors and their register entries,
// with two more ancestors only probable.
$people = $repository->people();
uasort($people, static fn (Person $a, Person $b): int => $b->k <=> $a->k);
$added = array_slice($people, 0, 3, true);
$documented = array_slice(
	array_filter(array_diff_key($people, $added), static fn (Person $p): bool => $p->st === Evidence::Documented),
	0,
	2,
	true,
);
$older = [];
$addedRecords = [];
foreach ($people as $slug => $person) {
	if (isset($added[$slug])) {
		array_push($addedRecords, ...$person->records);

		continue;
	}
	$older[$slug] = (isset($documented[$slug]) ? Evidence::Probable : $person->st)->value;
}
$store->refresh(
	NewsIndex::of($older, array_values(array_diff($current->records, $addedRecords)), $current->documents, $current->stories),
	time() - 30 * 86400,
);
$store->refresh($current, time() - 2 * 86400);

$cached = glob($cacheDir . '/*');
foreach ($cached !== false ? $cached : [] as $file) {
	unlink($file);
}
@rmdir($cacheDir);

echo 'Demo news written to ' . $newsDir . PHP_EOL;
