<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\SiteDataLoader;
use Rodokmen\Site\Tests\Support\Fixture;
use Rodokmen\Site\View\AncestorRepeats;

final class AncestorRepeatsTest extends TestCase
{
	private string $dir = '';

	protected function tearDown(): void
	{
		if ($this->dir !== '') {
			Fixture::removeDir($this->dir);
		}
	}

	public function testWithoutRepeatsEveryPlaceAboveAKnownChildIsDrawn(): void
	{
		$repeats = AncestorRepeats::of([['r'], ['f', null], ['ff', null, null, null]]);

		self::assertTrue($repeats->drawn(0, 0));
		self::assertTrue($repeats->drawn(1, 1), 'an unknown mother is an empty place');
		self::assertTrue($repeats->drawn(2, 1));
		self::assertFalse($repeats->drawn(2, 2), 'nobody above an unknown ancestor');
		self::assertFalse($repeats->isRepeat(2, 0));
		self::assertNull($repeats->mark(2, 0));
		self::assertSame([], $repeats->marked());
		self::assertSame(1, $repeats->times('ff'));
	}

	public function testACoupleMetTwiceSharesANumberAndHasItsAncestorsOnlyAtTheFirstPlace(): void
	{
		// Both parents descend from the couple x and y; Repository::ancestorGenerations() lists the ancestors of x
		// and y only above their first places.
		$repeats = AncestorRepeats::of([
			['r'],
			['f', 'm'],
			['x', 'y', 'mf', 'mm'],
			['xf', null, null, null, 'x', 'y', null, null],
			[null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null],
		]);

		self::assertFalse($repeats->isRepeat(2, 0));
		self::assertTrue($repeats->isRepeat(3, 4));
		self::assertTrue($repeats->isRepeat(3, 5));
		self::assertSame([1, 1, 1, 1], [$repeats->mark(2, 0), $repeats->mark(2, 1), $repeats->mark(3, 4), $repeats->mark(3, 5)]);
		self::assertNull($repeats->mark(3, 0));
		self::assertSame([1 => ['x', 'y']], $repeats->marked());
		self::assertSame(2, $repeats->times('x'));
		self::assertTrue($repeats->drawn(3, 0), 'the parents of the first place');
		self::assertTrue($repeats->drawn(3, 1), 'an unknown parent of the first place is an empty place');
		self::assertFalse($repeats->drawn(4, 8), 'no places above a repeated ancestor');
		self::assertFalse($repeats->drawn(4, 10));
	}

	public function testNumbersFollowTheFirstPlacesAndAncestorsAboveARepeatAreNotCounted(): void
	{
		// p is met three times, q twice, each first met in another couple. Without pruning (any list of
		// generations), the copies above a later place do not count.
		$repeats = AncestorRepeats::of([
			['r'],
			['f', 'm'],
			['p', null, 'q', 'p'],
			['pp', 'q', null, null, 'p', null, 'q', null],
		]);

		self::assertSame([1 => ['p'], 2 => ['q']], $repeats->marked());
		self::assertSame([1, 1, 1], [$repeats->mark(2, 0), $repeats->mark(2, 3), $repeats->mark(3, 4)]);
		self::assertSame([2, 2], [$repeats->mark(2, 2), $repeats->mark(3, 1)]);
		self::assertNull($repeats->mark(3, 6), 'above the repeated p');
		self::assertFalse($repeats->drawn(3, 6));
		self::assertSame(3, $repeats->times('p'));
		self::assertSame(2, $repeats->times('q'));
		self::assertNull($repeats->mark(3, 0));
	}

	public function testNotesNameTheAncestorsOfEachNumber(): void
	{
		$this->dir = Fixture::dataDir(Fixture::pedigreeCollapse());
		$config = Fixture::config($this->dir);
		$repository = new Repository($config, new SiteDataLoader($config));
		$repeats = AncestorRepeats::of($repository->ancestorGenerations('antonin-novak-2024', 5));

		self::assertSame([1 => 'Josef Novák – předek dvakrát'], $repeats->notes($repository));
		self::assertSame(
			[1 => 'JOSEF NOVÁK – předek dvakrát'],
			$repeats->notes($repository, mb_strtoupper(...)),
		);
		self::assertSame(
			[1 => 'Jan Novák a Marie Malá – předci třikrát'],
			AncestorRepeats::of([
				['r'],
				['jan-novak-1990', 'marie-mala-1992'],
				['jan-novak-1990', 'marie-mala-1992', 'jan-novak-1990', 'marie-mala-1992'],
			])->notes($repository),
		);
		self::assertSame(
			[1 => 'Jan Novák – předek třikrát, Marie Malá – předkyně dvakrát'],
			AncestorRepeats::of([
				['r'],
				['jan-novak-1990', 'marie-mala-1992'],
				['jan-novak-1990', 'marie-mala-1992', 'jan-novak-1990', null],
			])->notes($repository),
		);
	}
}
