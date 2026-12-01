<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Search;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Config;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\SiteDataLoader;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\Image\Thumbnails;
use Rodokmen\Site\Image\WebpResizer;
use Rodokmen\Site\Search\SearchIndex;
use Rodokmen\Site\Search\SearchItem;
use Rodokmen\Site\Tests\Support\Fixture;
use Rodokmen\Site\View\View;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_UNICODE;

final class SearchIndexTest extends TestCase
{
	private string $dir = '';

	protected function setUp(): void
	{
		$this->dir = Fixture::dataDir();
	}

	protected function tearDown(): void
	{
		Fixture::removeDir($this->dir);
	}

	public function testItemsOfEveryKind(): void
	{
		$items = $this->index()->items();

		self::assertSame(
			[
				SearchItem::TypePerson => 4,
				SearchItem::TypeRecord => 1,
				SearchItem::TypeStory => 2,
				SearchItem::TypePlace => 1,
			],
			array_count_values(array_map(static fn (SearchItem $item): string => $item->type, $items)),
		);
		self::assertEquals(
			new SearchItem(SearchItem::TypePlace, 'Praha', '', '', '/mapa#Praha', SearchItem::PlaceColor),
			$items[count($items) - 1],
		);
		$record = array_values(array_filter($items, static fn (SearchItem $item): bool => $item->type === SearchItem::TypeRecord))[0];
		self::assertSame(Repository::DefaultLineColor, $record->color);
		$story = array_values(array_filter($items, static fn (SearchItem $item): bool => $item->url === '/pribeh/malovi'))[0];
		self::assertSame('Marie (1992) Marie Malá se narodila jako dcera mlynáře.', $story->text, 'the story as plain text');
	}

	public function testItemKeepsTheCompactKeysOfTheClient(): void
	{
		self::assertSame(
			'{"t":"místo","n":"Praha","d":"","x":"","u":"\\/mapa#Praha","c":"#6b8f71"}',
			json_encode(
				new SearchItem(SearchItem::TypePlace, 'Praha', '', '', '/mapa#Praha', SearchItem::PlaceColor),
				JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
			),
		);
	}

	public function testJsonIsCachedUntilTheDataChange(): void
	{
		$index = $this->index();
		$json = $index->json();

		self::assertSame(json_encode($index->items(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $json);
		self::assertSame([$this->dir . '/cache/search/index.php'], glob($this->dir . '/cache/search/*'));

		// A stale entry under the current fingerprint would be served as it is: the cache answers.
		$cacheFile = $this->dir . '/cache/search/index.php';
		$entry = include $cacheFile;
		self::assertIsArray($entry);
		$entry['value'] = serialize('[]');
		file_put_contents($cacheFile, '<?php return ' . var_export($entry, true) . ';');
		self::assertSame('[]', $this->index()->json());

		// New data: built again and written over the old entry.
		$this->touch('/md/pribeh.md');
		self::assertSame($json, $this->index()->json());
		self::assertSame([$cacheFile], glob($this->dir . '/cache/search/*'));
	}

	public function testFingerprintFollowsTheDataAndTheStories(): void
	{
		$first = $this->index()->fingerprint();
		self::assertSame($first, $this->index()->fingerprint());

		$this->touch('/site.json');
		$second = $this->index()->fingerprint();
		self::assertNotSame($first, $second);

		$this->touch('/md/pribeh-malovi.md');
		self::assertNotSame($second, $this->index()->fingerprint());
	}

	public function testFingerprintFollowsTheCode(): void
	{
		// An update of the website (here the libraries) expires the index cached by the old code.
		mkdir($this->dir . '/vendor/composer', 0777, true);
		file_put_contents($this->dir . '/vendor/composer/installed.php', '<?php return [];');
		$first = $this->index($this->dir)->fingerprint();

		$this->touch('/vendor/composer/installed.php');
		self::assertNotSame($first, $this->index($this->dir)->fingerprint());
	}

	public function testFingerprintFollowsTheStoriesInADirectoryWithGlobCharacters(): void
	{
		$dir = $this->dir . '/data[1]';
		mkdir($dir);
		rename($this->dir . '/site.json', $dir . '/site.json');
		rename($this->dir . '/md', $dir . '/md');
		$index = new SearchIndex(...$this->services(Fixture::config($dir)));
		$first = $index->fingerprint();

		$this->touch('/data[1]/md/pribeh-malovi.md');
		self::assertNotSame($first, $index->fingerprint());
	}

	public function testJsonOfTheCallersFingerprint(): void
	{
		$index = $this->index();
		$json = $index->json('given');

		self::assertSame($json, $index->json('given'));
		$entry = include $this->dir . '/cache/search/index.php';
		self::assertIsArray($entry);
		self::assertSame('given', $entry['version']);
	}

	private function index(?string $rootDir = null): SearchIndex
	{
		return new SearchIndex(...$this->services(Fixture::config($this->dir, rootDir: $rootDir)));
	}

	/** @return array{Repository, Stories, View, Config} */
	private function services(Config $config): array
	{
		$repository = new Repository($config, new SiteDataLoader($config));
		$stories = new Stories($repository);

		return [$repository, $stories, new View($config, $repository, $stories, new Thumbnails($config, new WebpResizer())), $config];
	}

	/** Changes a data file as a sync does: a later modification time. */
	private function touch(string $file): void
	{
		$path = $this->dir . $file;
		$mtime = filemtime($path);
		self::assertNotFalse($mtime);
		touch($path, $mtime + 10);
		clearstatcache();
	}
}
