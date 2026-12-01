<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rodokmen\Site\View\Timeline;

final class TimelineTest extends TestCase
{
	private Timeline $timeline;

	protected function setUp(): void
	{
		$this->timeline = new Timeline();
	}

	/** @return iterable<string, array{string, string, string, string}> */
	public static function facts(): iterable
	{
		yield 'birth' => ['* 1. 5. 1990 Praha', 'birth', 'Narození', '1. 5. 1990 Praha'];
		yield 'marriage' => ['× 2015 Praha', 'marriage', 'Sňatek', '2015 Praha'];
		yield 'marriage symbol' => ['⚭ 2015', 'marriage', 'Sňatek', '2015'];
		yield 'death' => ['† 2020', 'death', 'Úmrtí', '2020'];
		yield 'baptism' => ['pokřtěn 2. 5. 1990', 'birth', 'Křest', 'pokřtěn 2. 5. 1990'];
		yield 'other' => ['  kovář v Lukavici  ', 'info', '', 'kovář v Lukavici'];
	}

	#[DataProvider('facts')]
	public function testFact(string $fact, string $type, string $label, string $text): void
	{
		self::assertSame(['type' => $type, 'label' => $label, 'text' => $text], $this->timeline->fact($fact));
	}

	public function testFactDate(): void
	{
		self::assertSame([1746, 423], $this->timeline->factDate('* 23. 4. 1746 Lomnice'));
		self::assertSame([1867, 300], $this->timeline->factDate('pokřtěn 3/1867'));
		self::assertSame([2012, 0], $this->timeline->factDate('† 2012'));
		self::assertSame([1890, 0], $this->timeline->factDate('rolník, 1890–1920 v Holicích'));
		self::assertNull($this->timeline->factDate('čp. 1234 a 12345'));
		self::assertNull($this->timeline->factDate('* Holice čp. 1850'));
	}

	public function testTimelineRunsFromBirthToDeath(): void
	{
		$facts = [
			'† 3. 1. 1950 Holice',
			'rolník v Holicích',
			'× 1919 Holice, Josefa Pokorná',
			'pokřtěn 15. 2. 1890',
			'* 14. 2. 1890 Holice čp. 112',
			'1914–1918 na frontě',
		];

		self::assertSame(
			['14. 2. 1890 Holice čp. 112', 'pokřtěn 15. 2. 1890', '1914–1918 na frontě', '1919 Holice, Josefa Pokorná', 'rolník v Holicích', '3. 1. 1950 Holice'],
			array_column($this->timeline->of($facts), 'text'),
		);
		self::assertSame(
			['narozen v Holicích', 'kovář', 'zemřel v Praze'],
			array_column($this->timeline->of(['† zemřel v Praze', 'kovář', '* narozen v Holicích']), 'text'),
		);
	}

	public function testTimelineKeepsBaptismAfterBirthAndBurialAfterDeath(): void
	{
		$facts = ['rolník', 'pohřben 5. 1. 1950 Holice', '† 3. 1. 1950 Holice', 'pokřtěn v Holicích', '* 14. 2. 1890 Holice'];

		self::assertSame(
			['14. 2. 1890 Holice', 'pokřtěn v Holicích', 'rolník', '3. 1. 1950 Holice', 'pohřben 5. 1. 1950 Holice'],
			array_column($this->timeline->of($facts), 'text'),
		);
	}
}
