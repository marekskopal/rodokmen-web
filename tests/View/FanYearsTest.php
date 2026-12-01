<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rodokmen\Site\View\FanYears;

final class FanYearsTest extends TestCase
{
	/** @return iterable<string, array{string, string}> lifespan, short form with "_" for the room to write in */
	public static function blanks(): iterable
	{
		yield 'both years' => ['1746 – 1801', '1746–1801'];
		yield 'unknown death' => ['1774 – ?', '1774–____'];
		yield 'death before a year' => ['1791 – před 1854', '1791–____'];
		yield 'approximate birth, unknown death' => ['asi 1700 – ?', '≈1700–____'];
		yield 'only death' => ['? – 1682', '____–1682'];
		yield 'only death, without a dash' => ['† 1682', '____–1682'];
		yield 'only death before a year' => ['? – před 1785', '____–před 1785'];
		yield 'died after a year' => ['? – po 1849', '____–po 1849'];
		yield 'nothing known stays empty' => ['? – ?', ''];
		yield 'no lifespan at all stays empty' => ['', ''];
		yield 'living' => ['* 1931', '* 1931'];
		yield 'hyphen instead of a dash' => ['1774 - ?', '1774–____'];
	}

	#[DataProvider('blanks')]
	public function testUnknownYearsAsRoomToWriteIn(string $y, string $expected): void
	{
		self::assertSame($expected, str_replace("\u{2007}", '_', new FanYears()->format($y, true)));
	}

	public function testTheRoomIsAsWideAsFourDigits(): void
	{
		// Figure spaces: each as wide as a digit, and SVG keeps them (it collapses only ASCII white space).
		self::assertSame('1774–' . str_repeat("\u{2007}", 4), new FanYears()->format('1774 – ?', true));
	}

	public function testWithoutBlanksNothingChanges(): void
	{
		$years = new FanYears();

		self::assertSame('1774–?', $years->format('1774 – ?'));
		self::assertSame('† 1682', $years->format('? – 1682'));
		self::assertSame('', $years->format('? – ?'));
		self::assertSame('1774–?', $years->format('1774 - ?'), 'a hyphen between spaces is the dash');
	}
}
