<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\News;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Config;
use Rodokmen\Site\News\NewsIndex;
use Rodokmen\Site\News\NewsStore;
use Rodokmen\Site\News\NewsStoreException;
use Rodokmen\Site\Tests\Support\Fixture;

final class NewsStoreTest extends TestCase
{
	private Config $config;

	private NewsStore $store;

	protected function setUp(): void
	{
		$this->config = Fixture::config();
		$this->store = new NewsStore($this->config);
	}

	protected function tearDown(): void
	{
		Fixture::removeDir($this->config->dataDir);
		Fixture::removeDir($this->config->newsDir);
	}

	public function testEmptyWithoutFiles(): void
	{
		self::assertNull($this->store->history()->hash);
		self::assertSame([], $this->store->history()->entries);
		self::assertDirectoryDoesNotExist($this->config->newsDir, 'reading creates nothing');
	}

	public function testRefreshKeepsTheHistoryAcrossRequests(): void
	{
		$this->store->refresh(self::index([]), 1000);
		$history = $this->store->refresh(self::index(['anna']), 2000);

		self::assertCount(1, $history->entries);
		self::assertEquals($history, new NewsStore($this->config)->history(), 'read again from the file');
		self::assertSame(['anna'], $history->entries[0]->people);
		self::assertSame(['news.json', 'news.lock', 'snapshot.json'], self::files($this->config->newsDir), 'no temporary file is left');

		$later = $this->store->refresh(self::index(['anna', 'josef']), 3000);
		self::assertCount(2, $later->entries);
		self::assertSame(['josef'], $later->entries[0]->people, 'compared with the data seen last, not the first ones');
	}

	public function testUnchangedDataWriteNothing(): void
	{
		$this->store->refresh(self::index([]), 1000);
		$file = $this->config->newsDir . '/news.json';
		file_put_contents($file, str_replace('"lastId": 0', '"lastId": 7', (string) file_get_contents($file)));

		self::assertSame(7, $this->store->refresh(self::index([]), 2000)->lastId, 'the file was not rewritten');
	}

	public function testBrokenHistoryIsAnError(): void
	{
		mkdir($this->config->newsDir, 0777, true);
		file_put_contents($this->config->newsDir . '/news.json', '{"version": 9}');

		$this->expectException(NewsStoreException::class);
		$this->store->history();
	}

	public function testBrokenSnapshotLosesOnlyThisChange(): void
	{
		$this->store->refresh(self::index([]), 1000);
		file_put_contents($this->config->newsDir . '/snapshot.json', 'nonsense');

		self::assertSame([], $this->store->refresh(self::index(['anna']), 2000)->entries);
		self::assertCount(1, $this->store->refresh(self::index(['anna', 'josef']), 3000)->entries, 'the snapshot works again');
	}

	public function testUnwritableFolderIsAnError(): void
	{
		file_put_contents($this->config->newsDir, 'a file, not a folder');

		try {
			$this->expectException(NewsStoreException::class);
			$this->store->refresh(self::index([]), 1000);
		} finally {
			unlink($this->config->newsDir);
		}
	}

	/** @param list<string> $extra slugs of persons besides jan */
	private static function index(array $extra): NewsIndex
	{
		return NewsIndex::of(['jan' => 'doc', ...array_fill_keys($extra, 'prob')], ['z1'], [], []);
	}

	/** @return list<string> */
	private static function files(string $dir): array
	{
		$all = scandir($dir);
		$files = array_values(array_diff($all !== false ? $all : [], ['.', '..']));
		sort($files);

		return $files;
	}
}
