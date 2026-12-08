<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Poster\Pdf;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\View\Poster\Pdf\GhostscriptProlog;
use Rodokmen\Site\View\Poster\PosterTrim;

final class GhostscriptPrologTest extends TestCase
{
	public function testInfoWithTheTitleInUtf16(): void
	{
		$prolog = new GhostscriptProlog();

		self::assertSame(
			"[ /GTS_PDFXVersion (PDF/X-4) /Title <FEFF0052006F00640020016F> /Trapped /False /DOCINFO pdfmark\n",
			$prolog->info('Rod ů', true),
		);
		self::assertStringNotContainsString('PDF/X', $prolog->info('Rod (a) \\', false));
	}

	public function testOutputIntentOfFogra39(): void
	{
		$intent = new GhostscriptProlog()->outputIntent('/usr/local/share/color/icc/ISOcoated_v2_eci.icc');

		self::assertStringContainsString('[{icc_PDFX} (/usr/local/share/color/icc/ISOcoated_v2_eci.icc) (r) file /PUT pdfmark', $intent);
		self::assertStringContainsString('/OutputConditionIdentifier (FOGRA39)', $intent);
		self::assertStringContainsString('/Info (Coated FOGRA39 \(ISO 12647-2:2004\))', $intent, 'parentheses escaped');
		self::assertStringContainsString('/S /GTS_PDFX', $intent);
		self::assertStringContainsString('[{Catalog} << /OutputIntents [ {OutputIntent_PDFX} ] >> /PUT pdfmark', $intent);
	}

	public function testOtherProfilesAreCustom(): void
	{
		$intent = new GhostscriptProlog()->outputIntent('/profiles/my (own).icc');

		self::assertStringContainsString('/OutputConditionIdentifier (Custom)', $intent);
		self::assertStringContainsString('(/profiles/my \(own\).icc) (r) file', $intent);
	}

	public function testBoxesOfTheSheetOnTheLargerPage(): void
	{
		$prolog = new GhostscriptProlog();

		// A4 with the bleed and the marks: the sheet 10 mm from the edges of the page, the bleed 3 mm past it.
		self::assertSame(
			'<< /EndPage { exch pop dup 2 ne { pop [ /TrimBox [28.346 28.346 623.622 870.236]'
			. ' /BleedBox [19.843 19.843 632.126 878.74] /PAGE pdfmark true } { pop false } ifelse } >> setpagedevice' . "\n",
			$prolog->boxes(210, 297, new PosterTrim(bleed: true, marks: true)),
		);
		self::assertStringContainsString(
			'/TrimBox [8.504 8.504 603.78 850.394] /BleedBox [0 0 612.283 858.898]',
			$prolog->boxes(210, 297, new PosterTrim(bleed: true)),
		);
		self::assertStringContainsString(
			'/TrimBox [28.346 28.346 623.622 870.236] /BleedBox [28.346 28.346 623.622 870.236]',
			$prolog->boxes(210, 297, new PosterTrim(marks: true)),
			'without the bleed it is the sheet itself',
		);
	}
}
