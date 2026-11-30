<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Share;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Config;
use Rodokmen\Site\Share\Share;
use Rodokmen\Site\Share\ShareStore;
use Rodokmen\Site\Share\ShareStoreException;
use Rodokmen\Site\Share\ShareStory;
use Rodokmen\Site\Tests\Support\Fixture;

final class ShareStoreTest extends TestCase
{
	private const Day = 86400;

	private string $dir;

	private Config $config;

	private ShareStore $store;

	protected function setUp(): void
	{
		$this->dir = Fixture::dataDir();
		$this->config = Fixture::config($this->dir);
		$this->store = new ShareStore($this->config);
	}

	protected function tearDown(): void
	{
		Fixture::removeDir($this->dir);
		Fixture::removeDir($this->config->shareDir);
		if (is_file($this->config->shareDir)) {
			unlink($this->config->shareDir);
		}
	}

	public function testEmptyWithoutFile(): void
	{
		self::assertSame([], $this->store->all());
		self::assertNull($this->store->find('0123456789abcdef'));
		self::assertDirectoryDoesNotExist($this->config->shareDir, 'reading creates nothing');
	}

	public function testAddFindAndListNewestFirst(): void
	{
		$old = self::share('aaaaaaaaaaaaaaaa', 1000, 'babička');
		$new = self::share('bbbbbbbbbbbbbbbb', 2000, 'teta Jana');
		$this->store->add($old, 1000);
		$this->store->add($new, 2000);

		self::assertEquals([$new, $old], $this->store->all());
		self::assertEquals($old, $this->store->find($old->id));
		self::assertEquals($old, new ShareStore($this->config)->find($old->id), 'read again from the file');
		self::assertStringContainsString('teta Jana', (string) file_get_contents($this->config->shareDir . '/shares.json'));
		self::assertSame(['shares.json', 'shares.lock'], self::files($this->config->shareDir), 'no temporary file is left');
	}

	public function testAddDoesNotReplaceAnExistingShare(): void
	{
		$share = self::share('aaaaaaaaaaaaaaaa', 1000);
		$this->store->add($share, 1000);

		try {
			$this->store->add($share->withExpires(9000), 1000);
			self::fail('An existing share must be changed with update()');
		} catch (ShareStoreException) {
			// Expected: the stored share stays as it was.
		}

		$this->store->update($share->id, static fn (Share $s): Share => $s->withExpires(9000), 1000);
		self::assertCount(1, $this->store->all());
		self::assertSame(9000, $this->store->find($share->id)?->expires);
	}

	public function testUpdate(): void
	{
		$share = self::share('aaaaaaaaaaaaaaaa', 1000);
		$this->store->add($share, 1000);

		$updated = $this->store->update($share->id, static fn (Share $s): Share => $s->used(1100), 1100);

		self::assertSame(1, $updated?->uses);
		self::assertSame(1, $this->store->find($share->id)?->uses);
		self::assertNull($this->store->update('cccccccccccccccc', static fn (Share $s): Share => $s->used(1100), 1100));
	}

	public function testUpdateOfALinkThatIsDroppedReturnsNull(): void
	{
		$now = 100 * self::Day;
		$share = self::share('aaaaaaaaaaaaaaaa', 0, expires: $now - 31 * self::Day);
		$this->store->add($share, 0);

		self::assertNull($this->store->update($share->id, static fn (Share $s): Share => $s->revoke($now), $now));
		self::assertNull($this->store->find($share->id));
	}

	public function testLinksEndedLongAgoAreDropped(): void
	{
		$now = 100 * self::Day;
		$expired = self::share('aaaaaaaaaaaaaaaa', 0, expires: $now - 31 * self::Day);
		$recentlyExpired = self::share('bbbbbbbbbbbbbbbb', 0, expires: $now - 29 * self::Day);
		$revoked = self::share('cccccccccccccccc', 0)->revoke($now - 31 * self::Day);
		$active = self::share('dddddddddddddddd', 0);
		foreach ([$expired, $recentlyExpired, $revoked, $active] as $share) {
			$this->store->add($share, 0);
		}

		$this->store->add(self::share('eeeeeeeeeeeeeeee', $now), $now);

		self::assertSame(
			['eeeeeeeeeeeeeeee', 'dddddddddddddddd', 'bbbbbbbbbbbbbbbb'],
			array_map(static fn (Share $s): string => $s->id, $this->store->all()),
		);
	}

	public function testBrokenFileIsNotOverwritten(): void
	{
		mkdir($this->config->shareDir);
		file_put_contents($this->config->shareDir . '/shares.json', '{"shares": [{"id": "x"}]}');

		try {
			$this->store->add(self::share('aaaaaaaaaaaaaaaa', 1000), 1000);
			self::fail('A broken file must not be replaced');
		} catch (ShareStoreException $e) {
			self::assertStringContainsString('Broken file', $e->getMessage());
		}

		self::assertSame('{"shares": [{"id": "x"}]}', file_get_contents($this->config->shareDir . '/shares.json'));
	}

	public function testUnknownVersionIsNotOverwritten(): void
	{
		mkdir($this->config->shareDir);
		file_put_contents($this->config->shareDir . '/shares.json', '{"version": 2, "shares": []}');

		try {
			$this->store->add(self::share('aaaaaaaaaaaaaaaa', 1000), 1000);
			self::fail('A file of a newer version must not be replaced');
		} catch (ShareStoreException $e) {
			self::assertStringContainsString('unknown version 2', $e->getMessage());
		}

		self::assertSame('{"version": 2, "shares": []}', file_get_contents($this->config->shareDir . '/shares.json'));
	}

	public function testUnwritableFolderFails(): void
	{
		file_put_contents($this->config->shareDir, 'not a folder');

		$this->expectException(ShareStoreException::class);
		$this->store->add(self::share('aaaaaaaaaaaaaaaa', 1000), 1000);
	}

	private static function share(string $id, int $created, string $label = '', ?int $expires = null): Share
	{
		return new Share($id, $label, $created, $expires, ShareStory::Main);
	}

	/** @return list<string> */
	private static function files(string $dir): array
	{
		$all = scandir($dir);
		$files = array_values(array_filter(
			$all !== false ? $all : [],
			static fn (string $file): bool => $file !== '.' && $file !== '..',
		));
		sort($files);

		return $files;
	}
}
