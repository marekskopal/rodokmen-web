<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Poster\Pdf;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Tests\Support\Fixture;
use Rodokmen\Site\Tests\Support\PdfPrograms;
use Rodokmen\Site\Tests\View\Poster\PosterTest;
use Rodokmen\Site\View\Poster\Orientation;
use Rodokmen\Site\View\Poster\PaperFormat;
use Rodokmen\Site\View\Poster\Pdf\CmykPreparation;
use Rodokmen\Site\View\Poster\Pdf\GhostscriptProlog;
use Rodokmen\Site\View\Poster\Pdf\PdfColor;
use Rodokmen\Site\View\Poster\Pdf\PdfOptions;
use Rodokmen\Site\View\Poster\Pdf\PdfTools;
use Rodokmen\Site\View\Poster\Pdf\PosterPdf;
use Rodokmen\Site\View\Poster\Pdf\ProcessRunner;
use Rodokmen\Site\View\Poster\Poster;
use Rodokmen\Site\View\Poster\PosterLayout;
use Rodokmen\Site\View\Poster\PosterOptions;
use Rodokmen\Site\View\Poster\PosterStyle;

/** The PDF made by the real rsvg-convert and Ghostscript (skipped where they are not installed; CI has them). */
final class PosterPdfProgramsTest extends TestCase
{
	/** A4 landscape in points. */
	private const Width = 297 * 72 / 25.4;

	private const Height = 210 * 72 / 25.4;

	private string $dir;

	private Repository $repository;

	private Poster $poster;

	protected function setUp(): void
	{
		PdfPrograms::requireComplete();
		$this->dir = Fixture::dataDir();
		[$this->repository, $this->poster] = PosterTest::poster($this->dir);
	}

	protected function tearDown(): void
	{
		if (isset($this->dir)) {
			Fixture::removeDir($this->dir);
		}
	}

	public function testRgbPdfOfTheSheet(): void
	{
		$pdf = $this->make(new PdfOptions(PdfColor::Rgb), PosterStyle::Simple);

		self::assertSame('%PDF-', substr($pdf, 0, 5));
		self::assertEqualsWithDelta([0.0, 0.0, self::Width, self::Height], $this->box($pdf, 'MediaBox'), .01, '1:1');
	}

	public function testCmykPdfX4WithTheBleedAndTheMarks(): void
	{
		$pdf = $this->make(new PdfOptions(PdfColor::Cmyk, bleed: true, marks: true), PosterStyle::Historical);
		$slug = 10 * 72 / 25.4;
		$bleed = 3 * 72 / 25.4;

		self::assertSame('%PDF-1.6', substr($pdf, 0, 8));
		self::assertEqualsWithDelta([0.0, 0.0, self::Width + 2 * $slug, self::Height + 2 * $slug], $this->box($pdf, 'MediaBox'), .01);
		self::assertEqualsWithDelta(
			[$slug, $slug, $slug + self::Width, $slug + self::Height],
			$this->box($pdf, 'TrimBox'),
			.01,
			'the sheet 1:1',
		);
		self::assertEqualsWithDelta(
			[$slug - $bleed, $slug - $bleed, $slug + self::Width + $bleed, $slug + self::Height + $bleed],
			$this->box($pdf, 'BleedBox'),
			.01,
		);
		// substr_count(), not assertStringContainsString(): a failure would print the whole PDF.
		self::assertSame(1, substr_count($pdf, '/OutputIntents'), 'the output intent');
		self::assertGreaterThan(0, substr_count($pdf, '/S /GTS_PDFX') + substr_count($pdf, '/S/GTS_PDFX'));
		// PDF/X-4 since Ghostscript 10.05, which the Docker image has; older ones make CMYK without the marking.
		$version = trim((string) shell_exec(escapeshellarg(PdfPrograms::ghostscript()) . ' --version'));
		if (version_compare($version, '10.05', '>=')) {
			self::assertGreaterThan(0, substr_count($pdf, 'GTS_PDFXVersion'), 'PDF/X-4');
		} else {
			self::assertSame(0, substr_count($pdf, 'GTS_PDFXVersion'));
		}
		self::assertSame(0, substr_count($pdf, '/DeviceRGB'), 'every colour in CMYK');
		self::assertSame(1, preg_match('#/FontFile[23]?\b#', $pdf), 'the fonts inside');
	}

	private function make(PdfOptions $options, PosterStyle $style): string
	{
		$config = Fixture::config(
			$this->dir,
			pdfRsvg: PdfPrograms::rsvg(),
			pdfGhostscript: PdfPrograms::ghostscript(),
			pdfIcc: PdfPrograms::icc(),
		);
		$pdf = new PosterPdf(
			$this->poster,
			new PdfTools($config),
			new ProcessRunner(),
			new GhostscriptProlog(),
			new CmykPreparation(),
			$config,
		);

		return $pdf->make(
			$this->person(),
			new PosterOptions(PosterLayout::PaintedTree, PaperFormat::A4, Orientation::Landscape, 2, $style, ''),
			$options,
			'Rodokmen Nováků',
		);
	}

	/** @return list<float> */
	private function box(string $pdf, string $name): array
	{
		self::assertSame(1, preg_match('#/' . $name . '\s*\[\s*([-\d.]+)\s+([-\d.]+)\s+([-\d.]+)\s+([-\d.]+)\s*\]#', $pdf, $match), $name);

		return array_values(array_map(floatval(...), array_slice($match, 1)));
	}

	private function person(): Person
	{
		$person = $this->repository->person('antonin-novak-2024');
		self::assertNotNull($person);

		return $person;
	}
}
