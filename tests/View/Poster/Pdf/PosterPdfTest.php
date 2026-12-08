<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Poster\Pdf;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Config;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Tests\Support\Fixture;
use Rodokmen\Site\Tests\View\Poster\PosterTest;
use Rodokmen\Site\View\Poster\Orientation;
use Rodokmen\Site\View\Poster\PaperFormat;
use Rodokmen\Site\View\Poster\Pdf\CmykPreparation;
use Rodokmen\Site\View\Poster\Pdf\CommandRunner;
use Rodokmen\Site\View\Poster\Pdf\GhostscriptProlog;
use Rodokmen\Site\View\Poster\Pdf\PdfColor;
use Rodokmen\Site\View\Poster\Pdf\PdfException;
use Rodokmen\Site\View\Poster\Pdf\PdfOptions;
use Rodokmen\Site\View\Poster\Pdf\PdfTools;
use Rodokmen\Site\View\Poster\Pdf\PosterPdf;
use Rodokmen\Site\View\Poster\Poster;
use Rodokmen\Site\View\Poster\PosterLayout;
use Rodokmen\Site\View\Poster\PosterOptions;
use Rodokmen\Site\View\Poster\PosterStyle;
use const GLOB_ONLYDIR;

/** Which programs make the PDF with which options – with a runner that only pretends (PosterPdfProgramsTest runs them). */
final class PosterPdfTest extends TestCase
{
	private string $dir;

	private Repository $repository;

	private Poster $poster;

	private RecordingRunner $runner;

	protected function setUp(): void
	{
		$this->dir = Fixture::dataDir();
		[$this->repository, $this->poster] = PosterTest::poster($this->dir);
		$this->runner = new RecordingRunner();
		mkdir($this->dir . '/bin');
		foreach (['rsvg-convert', 'gs'] as $name) {
			file_put_contents($this->dir . '/bin/' . $name, "#!/bin/sh\n");
			chmod($this->dir . '/bin/' . $name, 0755);
		}
		file_put_contents($this->dir . '/ISOcoated_v2_eci.icc', 'icc');
	}

	protected function tearDown(): void
	{
		Fixture::removeDir($this->dir);
	}

	public function testRgbOfTheSheetAloneNeedsOnlyRsvg(): void
	{
		$config = Fixture::config($this->dir, pdfRsvg: $this->dir . '/bin/rsvg-convert', pdfGhostscript: $this->dir . '/missing');
		$pdf = $this->pdf($config)->make($this->person(), $this->options(), new PdfOptions(PdfColor::Rgb), 'Rod');

		self::assertSame('%PDF from rsvg-convert', $pdf);
		self::assertCount(1, $this->runner->commands);
		self::assertSame($this->dir . '/bin/rsvg-convert', $this->runner->commands[0][0]);
		self::assertSame('--format=pdf', $this->runner->commands[0][1]);
		$svg = $this->runner->inputs['poster.svg'] ?? '';
		self::assertStringContainsString('viewBox="0 0 297 210" width="297mm" height="210mm"', $svg, '1:1, A4 landscape');
		self::assertStringNotContainsString('pst-crop', $svg);
		self::assertSame([], glob($this->dir . '/cache/pdf/*/*'), 'the working files are gone');
	}

	public function testRgbGoesThroughGhostscriptWhenThereIsOne(): void
	{
		$pdf = $this->pdf()->make($this->person(), $this->options(), new PdfOptions(PdfColor::Rgb), 'Rod');

		self::assertSame('%PDF from gs', $pdf);
		self::assertCount(2, $this->runner->commands);
		self::assertContains('-dWriteObjStms=false', $this->runner->commands[1], 'plain objects, unlike cairo\'s');
		self::assertStringStartsWith('[ /Title <FEFF', $this->runner->inputs['prolog.ps'] ?? '');
		self::assertStringNotContainsString('TrimBox', $this->runner->inputs['prolog.ps'] ?? '');
	}

	public function testRgbWithTheMarksSetsTheBoxesWithGhostscript(): void
	{
		$this->pdf()->make($this->person(), $this->options(), new PdfOptions(PdfColor::Rgb, marks: true), 'Rod');

		self::assertCount(2, $this->runner->commands);
		self::assertStringContainsString(
			'viewBox="-10 -10 317 230" width="317mm" height="230mm"',
			$this->runner->inputs['poster.svg'] ?? '',
		);
		self::assertStringContainsString('class="pst-crop"', $this->runner->inputs['poster.svg'] ?? '');
		$gs = $this->runner->commands[1];
		self::assertSame($this->dir . '/bin/gs', $gs[0]);
		self::assertContains('-dSAFER', $gs);
		self::assertContains('-sColorConversionStrategy=LeaveColorUnchanged', $gs);
		self::assertNotContains('-dPDFX=4', $gs);
		self::assertStringContainsString('/TrimBox [28.346 28.346', $this->runner->inputs['prolog.ps'] ?? '');
		self::assertStringNotContainsString('GTS_PDFX', $this->runner->inputs['prolog.ps'] ?? '');
	}

	public function testCmykIsPdfX4WithTheProfileAndGreyBlack(): void
	{
		$pdf = $this->pdf()->make($this->person(), $this->options(), new PdfOptions(PdfColor::Cmyk, bleed: true), 'Rod Nováků');

		self::assertSame('%PDF from gs', $pdf);
		self::assertCount(3, $this->runner->commands);
		[, $plain, $cmyk] = $this->runner->commands;
		self::assertContains('-dCompressPages=false', $plain, 'the colours readable for CmykPreparation');
		self::assertSame("%PDF\n0 g     \n", $this->runner->inputs['gray.pdf'] ?? '', 'black as grey before the conversion');
		$icc = $this->dir . '/ISOcoated_v2_eci.icc';
		foreach (['-dPDFX=4', '-sColorConversionStrategy=CMYK', '-sProcessColorModel=DeviceCMYK', '-sOutputICCProfile=' . $icc, '--permit-file-read=' . $icc] as $argument) {
			self::assertContains($argument, $cmyk);
		}
		self::assertSame('gray.pdf', basename(end($cmyk)));
		$prolog = $this->runner->inputs['prolog.ps'] ?? '';
		self::assertStringContainsString('/GTS_PDFXVersion (PDF/X-4)', $prolog);
		self::assertStringContainsString('/OutputConditionIdentifier (FOGRA39)', $prolog);
		self::assertStringContainsString('/TrimBox [8.504 8.504 850.394 603.78] /BleedBox [0 0 858.898 612.283]', $prolog);
		self::assertStringContainsString('viewBox="-3 -3 303 216"', $this->runner->inputs['poster.svg'] ?? '');
	}

	public function testOlderGhostscriptMakesCmykWithTheOutputIntentButNotPdfX(): void
	{
		$this->runner = new RecordingRunner('10.02.1');
		$this->pdf()->make($this->person(), $this->options(), new PdfOptions(PdfColor::Cmyk), 'Rod');

		self::assertCount(3, $this->runner->commands);
		self::assertNotContains('-dPDFX=4', $this->runner->commands[2]);
		self::assertContains('-sColorConversionStrategy=CMYK', $this->runner->commands[2]);
		$prolog = $this->runner->inputs['prolog.ps'] ?? '';
		self::assertStringNotContainsString('GTS_PDFXVersion', $prolog);
		self::assertStringContainsString('/OutputConditionIdentifier (FOGRA39)', $prolog);
	}

	public function testMissingProgramsFailBeforeRunningAnything(): void
	{
		$config = Fixture::config($this->dir, pdfRsvg: $this->dir . '/bin/rsvg-convert');

		try {
			$this->pdf($config)->make($this->person(), $this->options(), new PdfOptions(PdfColor::Cmyk), 'Rod');
			self::fail('CMYK without Ghostscript');
		} catch (PdfException) {
			self::assertSame([], $this->runner->commands);
		}
	}

	public function testAFailingProgramLeavesNoWorkingFiles(): void
	{
		$runner = new class implements CommandRunner {
			public function run(array $command, int $timeout): string
			{
				throw new PdfException('rsvg-convert failed (1): broken');
			}
		};
		$config = $this->config();

		try {
			$this->pdf($config, $runner)->make($this->person(), $this->options(), new PdfOptions(PdfColor::Rgb), 'Rod');
			self::fail('the failure comes through');
		} catch (PdfException $exception) {
			self::assertStringContainsString('broken', $exception->getMessage());
		}

		self::assertSame([], glob($this->dir . '/cache/pdf/*/*'));
	}

	public function testTheFilesOfAKilledWorkerGoWithTheNextPdf(): void
	{
		mkdir($this->dir . '/cache/pdf/0123456789abcdef', 0775, true);
		file_put_contents($this->dir . '/cache/pdf/0123456789abcdef/rgb.pdf', '%PDF left behind');

		$this->pdf()->make($this->person(), $this->options(), new PdfOptions(PdfColor::Rgb), 'Rod');

		self::assertSame([], glob($this->dir . '/cache/pdf/*', GLOB_ONLYDIR));
	}

	private function pdf(?Config $config = null, ?CommandRunner $runner = null): PosterPdf
	{
		$config ??= $this->config();

		return new PosterPdf(
			$this->poster,
			new PdfTools($config),
			$runner ?? $this->runner,
			new GhostscriptProlog(),
			new CmykPreparation(),
			$config,
		);
	}

	private function config(): Config
	{
		return Fixture::config(
			$this->dir,
			pdfRsvg: $this->dir . '/bin/rsvg-convert',
			pdfGhostscript: $this->dir . '/bin/gs',
			pdfIcc: $this->dir . '/ISOcoated_v2_eci.icc',
		);
	}

	private function options(): PosterOptions
	{
		return new PosterOptions(PosterLayout::Fan, PaperFormat::A4, Orientation::Landscape, 2, PosterStyle::Simple, '');
	}

	private function person(): Person
	{
		$person = $this->repository->person('antonin-novak-2024');
		self::assertNotNull($person);

		return $person;
	}
}
