<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Data\Year;

final class YearTest extends TestCase
{
	/** @return iterable<string, array{string, int|null}> */
	public static function firstYears(): iterable
	{
		yield 'lifespan' => ['1746 – 1801', 1746];
		yield 'full date' => ['23.4.1746', 1746];
		yield 'month and year' => ['3/1867', 1867];
		yield 'approximate' => ['asi 1700', 1700];
		yield 'living' => ['* 2024', 2024];
		yield 'range of birth years' => ['1850/1851', 1850];
		yield 'unknown birth' => ['? – před 1785', 1785];
		yield 'before the registers' => ['1490 – 1550', 1490];
		yield 'three digits' => ['asi 999', null];
		yield 'part of a longer number' => ['č. 117465', null];
		yield 'too late' => ['2100', null];
		yield 'nothing' => ['? – ?', null];
		yield 'empty' => ['', null];
	}

	#[DataProvider('firstYears')]
	public function testFirst(string $text, ?int $expected): void
	{
		self::assertSame($expected, Year::first($text));
	}

	public function testAll(): void
	{
		self::assertSame([1746, 1801], Year::all('asi 1746 – po 1801'));
		self::assertSame([1850, 1851], Year::all('1850/1851'));
		self::assertSame([1000, 2099], Year::all('0999 1000 2099 2100'));
		self::assertSame([], Year::all('? – ?'));
	}
}
