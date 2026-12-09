<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Poster;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rodokmen\Site\View\Poster\LabelOptions;

final class LabelOptionsTest extends TestCase
{
	/** @return iterable<string, array{string, string}> name, name without the marks of an uncertain reading */
	public static function names(): iterable
	{
		yield 'after the name' => ['Jan Novák (?)', 'Jan Novák'];
		yield 'inside the name' => ['Mathias (?) Fitzner', 'Mathias Fitzner'];
		yield 'between two words' => ['Jan(?)Novák', 'Jan Novák'];
		yield 'before a comma' => ['Novák (?), Jan', 'Novák, Jan'];
		yield 'only the mark' => ['Beneš (?)', 'Beneš'];
		yield 'other notes stay' => ['Petr Novák (* 1993)', 'Petr Novák (* 1993)'];
		yield 'a certain name' => ['Marie Nováková roz. Malá', 'Marie Nováková roz. Malá'];
	}

	#[DataProvider('names')]
	public function testHidesTheMarksOfAnUncertainReading(string $name, string $expected): void
	{
		self::assertSame($expected, new LabelOptions(hideUncertain: true)->name($name));
		self::assertSame($name, new LabelOptions()->name($name), 'shown by default');
	}
}
