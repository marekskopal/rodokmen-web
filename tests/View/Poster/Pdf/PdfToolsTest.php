<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Poster\Pdf;

use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Tests\Support\Fixture;
use Rodokmen\Site\View\Poster\Pdf\PdfColor;
use Rodokmen\Site\View\Poster\Pdf\PdfOptions;
use Rodokmen\Site\View\Poster\Pdf\PdfTools;

#[BackupGlobals(false)]
final class PdfToolsTest extends TestCase
{
	private string $dir;

	private string|false $path;

	protected function setUp(): void
	{
		$this->dir = Fixture::dataDir();
		$this->path = getenv('PATH');
		mkdir($this->dir . '/bin');
		foreach (['rsvg-convert', 'gs'] as $name) {
			file_put_contents($this->dir . '/bin/' . $name, "#!/bin/sh\n");
			chmod($this->dir . '/bin/' . $name, 0755);
		}
		file_put_contents($this->dir . '/profile.icc', 'icc');
	}

	protected function tearDown(): void
	{
		putenv($this->path === false ? 'PATH' : 'PATH=' . $this->path);
		Fixture::removeDir($this->dir);
	}

	public function testFindsTheProgramsInThePath(): void
	{
		putenv('PATH=/nowhere:' . $this->dir . '/bin');
		$tools = new PdfTools(Fixture::config($this->dir, pdfIcc: $this->dir . '/profile.icc'));

		self::assertSame($this->dir . '/bin/rsvg-convert', $tools->rsvg);
		self::assertSame($this->dir . '/bin/gs', $tools->ghostscript);
		self::assertSame($this->dir . '/profile.icc', $tools->icc);
		self::assertTrue($tools->canCmyk());
		self::assertTrue($tools->supports(new PdfOptions(PdfColor::Cmyk, bleed: true, marks: true)));
	}

	public function testConfiguredProgramsWin(): void
	{
		putenv('PATH=/nowhere');
		$tools = new PdfTools(
			Fixture::config($this->dir, pdfRsvg: $this->dir . '/bin/rsvg-convert', pdfGhostscript: $this->dir . '/bin/gs'),
		);

		self::assertSame($this->dir . '/bin/rsvg-convert', $tools->rsvg);
		self::assertSame($this->dir . '/bin/gs', $tools->ghostscript);
		self::assertNull($tools->icc);
	}

	public function testWhatIsMissingSwitchesItsPartOff(): void
	{
		putenv('PATH=/nowhere');
		$none = new PdfTools(Fixture::config($this->dir, pdfRsvg: $this->dir . '/missing', pdfIcc: $this->dir . '/missing.icc'));
		self::assertFalse($none->canRender());
		self::assertFalse($none->supports(new PdfOptions(PdfColor::Rgb)));

		// Without Ghostscript: an RGB PDF of the sheet alone.
		$rsvg = new PdfTools(Fixture::config($this->dir, pdfRsvg: $this->dir . '/bin/rsvg-convert', pdfIcc: $this->dir . '/profile.icc'));
		self::assertTrue($rsvg->supports(new PdfOptions(PdfColor::Rgb)));
		self::assertFalse($rsvg->supports(new PdfOptions(PdfColor::Rgb, bleed: true)));
		self::assertFalse($rsvg->supports(new PdfOptions(PdfColor::Cmyk)));

		// Without the profile: no CMYK, but the bleed.
		$noProfile = new PdfTools(
			Fixture::config($this->dir, pdfRsvg: $this->dir . '/bin/rsvg-convert', pdfGhostscript: $this->dir . '/bin/gs'),
		);
		self::assertTrue($noProfile->supports(new PdfOptions(PdfColor::Rgb, marks: true)));
		self::assertFalse($noProfile->canCmyk());
	}
}
