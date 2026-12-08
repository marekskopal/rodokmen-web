<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Poster;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\View\Poster\PosterCropMarks;
use Rodokmen\Site\View\Poster\PosterTrim;

/** The bleed and the crop marks around the sheet of a PDF for a print shop. */
final class PosterTrimTest extends TestCase
{
	public function testThePageGrowsForTheBleedAndMoreForTheMarks(): void
	{
		self::assertSame(0.0, new PosterTrim()->outset());
		self::assertTrue(new PosterTrim()->isNone());
		self::assertSame(3.0, new PosterTrim(bleed: true)->outset());
		self::assertSame(3.0, new PosterTrim(bleed: true)->bleedSize());
		self::assertSame(10.0, new PosterTrim(marks: true)->outset());
		self::assertSame(0.0, new PosterTrim(marks: true)->bleedSize(), 'marks without the bleed: white past the edge');
		self::assertSame(10.0, new PosterTrim(bleed: true, marks: true)->outset());
		self::assertFalse(new PosterTrim(marks: true)->isNone());
	}

	public function testCropMarksPointAwayFromEveryCornerOutsideTheBleed(): void
	{
		$marks = new PosterCropMarks()->draw(210, 297);
		self::assertNotFalse(simplexml_load_string('<svg xmlns="http://www.w3.org/2000/svg">' . $marks . '</svg>'));
		self::assertStringContainsString('stroke="#000000" stroke-width="0.088"', $marks, '0.25 pt in black');

		$path = preg_match('/ d="([^"]+)"/', $marks, $match) === 1 ? $match[1] : '';
		self::assertSame('M-3 0H-8M0 -3V-8M-3 297H-8M0 300V305M213 0H218M210 -3V-8M213 297H218M210 300V305', $path);
		// Every line stays clear of the bleed and inside the room around the sheet.
		preg_match_all('/-?\d+(?:\.\d+)?/', $path, $numbers);
		foreach ($numbers[0] as $number) {
			$value = (float) $number;
			self::assertTrue($value >= -PosterTrim::Slug && $value <= 297 + PosterTrim::Slug, $number);
		}
	}
}
