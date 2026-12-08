<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Poster\Pdf;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\View\Poster\Pdf\CmykPreparation;
use Rodokmen\Site\View\Poster\Pdf\PdfException;

/** Black and grey become grey (the black plate alone), other colours stay, transparency groups lose their RGB space. */
final class CmykPreparationTest extends TestCase
{
	public function testBlackAndGreysBecomeGrey(): void
	{
		$content = "q\n0 0 0 rg\n0.2 0.2 0.2 RG\n0.164795 0.148926 0.133301 rg\nBT /F1 12 Tf (Jan) Tj ET\nQ\n";
		$gray = new CmykPreparation()->apply($content);

		self::assertSame(strlen($content), strlen($gray), 'the offsets of the objects still hold');
		self::assertStringContainsString("\n0 g     \n", $gray);
		self::assertStringContainsString("\n0.2 G", $gray);
		self::assertMatchesRegularExpression('/\n0\.15\d* g +\n/', $gray, 'the simple style\'s ink, a warm near-black');
		self::assertStringNotContainsString(' rg', $gray);
		self::assertStringNotContainsString(' RG', $gray);
	}

	public function testColoursStay(): void
	{
		$content = "q\n0.478 0.243 0.169 rg\n0.659 0.251 0.165 RG\n0.231 0.149 0.078 rg\nQ\n";

		self::assertSame($content, new CmykPreparation()->apply($content), 'the accent, vermilion and the historical brown ink');
	}

	public function testOnlyWholeOperatorsChange(): void
	{
		$content = "(0 0 0 rg) Tj\n10 0 0 rgb\nx0 0 0 rg\n";

		self::assertSame($content, new CmykPreparation()->apply($content));
	}

	public function testTransparencyGroupsBlendInTheOutputsColours(): void
	{
		$object = "42 0 obj\n<</Type/Group\n/S/Transparency\n/I true\n/CS/DeviceRGB>>endobj\n<</CS /DeviceRGB /K false>>\n";
		$prepared = new CmykPreparation()->apply($object);

		self::assertSame(strlen($object), strlen($prepared));
		self::assertStringNotContainsString('DeviceRGB', $prepared);
		self::assertStringContainsString("/I true\n             >>endobj", $prepared);
		self::assertSame('/ColorSpace/DeviceRGBX', new CmykPreparation()->apply('/ColorSpace/DeviceRGBX'), 'only the group key');
	}

	public function testAFailedSearchIsAnErrorNotAnEmptyPdf(): void
	{
		$limit = (string) ini_get('pcre.backtrack_limit');
		$jit = (string) ini_get('pcre.jit');
		ini_set('pcre.backtrack_limit', '1');
		ini_set('pcre.jit', '0');

		try {
			$this->expectException(PdfException::class);
			new CmykPreparation()->apply(str_repeat("0.5 0.5 0.5 rg\n", 1000));
		} finally {
			ini_set('pcre.backtrack_limit', $limit);
			ini_set('pcre.jit', $jit);
		}
	}
}
