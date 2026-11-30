<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Share;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Data\ArrayReader;
use Rodokmen\Site\Share\Share;
use Rodokmen\Site\Share\ShareStory;
use const PHP_INT_MAX;

final class ShareTest extends TestCase
{
	private const Id = '0123456789abcdef';

	public function testNewIdIsValid(): void
	{
		self::assertMatchesRegularExpression('/^[0-9a-f]{16}$/', Share::newId());
		self::assertNotSame(Share::newId(), Share::newId());
	}

	public function testActiveUntilExpiredOrRevoked(): void
	{
		$share = self::share(expires: 2000);

		self::assertTrue($share->isActive(1999));
		self::assertFalse($share->isActive(2000));
		self::assertNull($share->endedAt(1999));
		self::assertSame(2000, $share->endedAt(3000));

		$revoked = $share->revoke(1500);
		self::assertFalse($revoked->isActive(1600));
		self::assertSame(1500, $revoked->endedAt(1600));
		self::assertSame(1500, $revoked->revoke(1800)->revoked, 'revoking again keeps the first time');

		self::assertTrue(self::share(expires: null)->isActive(PHP_INT_MAX));
	}

	public function testExpiryCanBeChangedAndRemoved(): void
	{
		$share = self::share(expires: 2000);

		self::assertSame(5000, $share->withExpires(5000)->expires);
		self::assertNull($share->withExpires(null)->expires);
	}

	public function testUseIsCounted(): void
	{
		$share = self::share()->used(1100)->used(1200);

		self::assertSame(2, $share->uses);
		self::assertSame(1200, $share->lastUsed);
	}

	public function testRoundTrip(): void
	{
		$share = new Share(self::Id, 'teta Jana', 1000, 2000, ShareStory::Line, 'malovi', 'jan-novak-1990', 3, false, 1500, 4, 1400);

		self::assertEquals($share, Share::fromReader(ArrayReader::of($share->toArray())));
		self::assertTrue($share->sharesStories());
		self::assertTrue($share->sharesAncestors());
	}

	/** @return iterable<string, array{callable(): Share}> */
	public static function invalidShares(): iterable
	{
		yield 'bad id' => [static fn (): Share => new Share('xyz', '', 1, null, ShareStory::All)];
		yield 'nothing shared' => [static fn (): Share => new Share(self::Id, '', 1, null)];
		yield 'line story without a line' => [static fn (): Share => new Share(self::Id, '', 1, null, ShareStory::Line)];
		yield 'line with another story' => [static fn (): Share => new Share(self::Id, '', 1, null, ShareStory::All, 'malovi')];
		yield 'zero depth' => [static fn (): Share => new Share(self::Id, '', 1, null, ancestorsRoot: 'jan', ancestorsDepth: 0)];
		yield 'depth without a person' => [static fn (): Share => new Share(self::Id, '', 1, null, ShareStory::All, ancestorsDepth: 2)];
	}

	/** @param callable(): Share $create */
	#[DataProvider('invalidShares')]
	public function testInvalidShareIsRejected(callable $create): void
	{
		$this->expectException(InvalidArgumentException::class);
		$create();
	}

	private static function share(?int $expires = null): Share
	{
		return new Share(self::Id, '', 1000, $expires, ShareStory::Main);
	}
}
