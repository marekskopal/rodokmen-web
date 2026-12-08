<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Poster\Pdf;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\View\Poster\Pdf\NeutralGray;

/** Black and grey colours of the page become grey (the black plate alone), the others stay as they are. */
final class NeutralGrayTest extends TestCase
{
	public function testBlackAndGreysBecomeGrey(): void
	{
		$content = "q\n0 0 0 rg\n0.2 0.2 0.2 RG\n0.164795 0.148926 0.133301 rg\nBT /F1 12 Tf (Jan) Tj ET\nQ\n";
		$gray = new NeutralGray()->apply($content);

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

		self::assertSame($content, new NeutralGray()->apply($content), 'the accent, vermilion and the historical brown ink');
	}

	public function testOnlyWholeOperatorsChange(): void
	{
		$content = "(0 0 0 rg) Tj\n10 0 0 rgb\nx0 0 0 rg\n";

		self::assertSame($content, new NeutralGray()->apply($content));
	}
}
