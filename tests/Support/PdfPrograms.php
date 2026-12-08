<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Support;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;

/**
 * The programs that make the poster's PDF on this computer, for the tests that run them: rsvg-convert, Ghostscript
 * and a CMYK profile (the ISO Coated v2 of the Docker image, or the one Ghostscript comes with). '' when missing.
 */
final readonly class PdfPrograms
{
	private const Profiles = [
		'/usr/local/share/color/icc/ISOcoated_v2_eci.icc',
		'/usr/share/ghostscript/*/iccprofiles/default_cmyk.icc',
		'/usr/share/color/icc/ghostscript/default_cmyk.icc',
		'/usr/local/share/ghostscript/*/iccprofiles/default_cmyk.icc',
		'/opt/homebrew/share/ghostscript/*/iccprofiles/default_cmyk.icc',
		'/opt/homebrew/share/ghostscript/iccprofiles/default_cmyk.icc',
	];

	public static function rsvg(): string
	{
		return self::program('rsvg-convert');
	}

	public static function ghostscript(): string
	{
		return self::program('gs');
	}

	public static function icc(): string
	{
		foreach (self::Profiles as $pattern) {
			$found = glob($pattern);
			if ($found !== false && $found !== []) {
				return $found[0];
			}
		}

		return '';
	}

	/** Whether everything for a CMYK PDF with the bleed is here. */
	public static function complete(): bool
	{
		return self::rsvg() !== '' && self::ghostscript() !== '' && self::icc() !== '';
	}

	/** Skips the test without them – or fails it where they must be (RODOKMEN_PDF_TESTS=1 in CI). */
	public static function requireComplete(): void
	{
		if (self::complete()) {
			return;
		}

		$message = 'rsvg-convert, Ghostscript or a CMYK profile is not installed';
		if (getenv('RODOKMEN_PDF_TESTS') === '1') {
			Assert::fail($message);
		}

		TestCase::markTestSkipped($message);
	}

	private static function program(string $name): string
	{
		foreach (explode(':', (string) getenv('PATH')) as $directory) {
			$file = $directory . '/' . $name;
			if ($directory !== '' && is_file($file) && is_executable($file)) {
				return $file;
			}
		}

		return '';
	}
}
