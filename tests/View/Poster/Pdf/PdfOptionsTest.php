<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Poster\Pdf;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\View\Poster\Pdf\PdfColor;
use Rodokmen\Site\View\Poster\Pdf\PdfOptions;

final class PdfOptionsTest extends TestCase
{
	public function testCmykWithoutTrimByDefault(): void
	{
		$options = PdfOptions::fromQuery([]);

		self::assertSame(PdfColor::Cmyk, $options->color);
		self::assertFalse($options->bleed);
		self::assertFalse($options->marks);
		self::assertTrue($options->trim()->isNone());
		self::assertSame('-cmyk', $options->fileSuffix());
	}

	public function testChoicesFromTheQuery(): void
	{
		$options = PdfOptions::fromQuery(['barvy' => 'rgb', 'spadavka' => '1', 'znacky' => '1']);

		self::assertSame(PdfColor::Rgb, $options->color);
		self::assertTrue($options->trim()->bleed);
		self::assertTrue($options->trim()->marks);
		self::assertSame('-rgb-spadavka-znacky', $options->fileSuffix());
	}

	public function testInvalidValuesFallBack(): void
	{
		$options = PdfOptions::fromQuery(['barvy' => 'pantone', 'spadavka' => 'ano', 'znacky' => ['1']]);

		self::assertEquals(new PdfOptions(), $options);
	}

	public function testRgbByDefaultWhereTheServerCannotMakeCmyk(): void
	{
		self::assertSame(PdfColor::Rgb, PdfOptions::fromQuery([], PdfColor::Rgb)->color);
		self::assertSame(PdfColor::Cmyk, PdfOptions::fromQuery(['barvy' => 'cmyk'], PdfColor::Rgb)->color, 'a choice stays');
	}
}
