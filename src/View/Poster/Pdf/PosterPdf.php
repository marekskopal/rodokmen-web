<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster\Pdf;

use Rodokmen\Site\Config;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\View\Poster\Poster;
use Rodokmen\Site\View\Poster\PosterOptions;
use const GLOB_ONLYDIR;
use const LOCK_EX;
use const LOCK_UN;

/**
 * The poster as a PDF for a print shop: drawn 1:1 on the paper (plus the bleed and the crop marks), vector, with the
 * fonts inside. rsvg-convert makes the PDF from the SVG; Ghostscript gives it the title and the boxes of the page and
 * writes it in plain objects, and for CMYK writes the black and grey colours as grey (CmykPreparation) and converts the
 * rest with the ICC profile into PDF/X-4 (a CMYK PDF with the same output intent with Ghostscript before 10.05).
 */
final readonly class PosterPdf
{
	/** Longest a program may run, in seconds (an A0 painted tree takes a few). */
	private const Timeout = 120;

	/** Ghostscript writes PDF/X-4 since 10.05; older ones make a CMYK PDF with the same output intent. */
	private const PdfX4Since = '10.05';

	public function __construct(
		private Poster $poster,
		private PdfTools $tools,
		private CommandRunner $runner,
		private GhostscriptProlog $prolog,
		private CmykPreparation $cmykPreparation,
		private Config $config,
	) {
	}

	/**
	 * The PDF's content; throws PdfException when the programs for these options are missing or fail.
	 *
	 * @param string $title of the document
	 */
	public function make(Person $person, PosterOptions $options, PdfOptions $pdf, string $title): string
	{
		if (!$this->tools->supports($pdf)) {
			throw new PdfException('The programs for this PDF are not installed');
		}

		$base = $this->config->cacheDir . '/pdf';
		if (!is_dir($base)) {
			@mkdir($base, 0775, true);
		}

		// One PDF at a time: an A0 poster takes a few hundred MB of memory in the programs.
		$lock = @fopen($base . '/lock', 'c');
		if ($lock === false) {
			throw new PdfException('Cannot open the lock in ' . $base);
		}

		$dir = $base . '/' . bin2hex(random_bytes(8));

		try {
			flock($lock, LOCK_EX);
			// With the lock held no other PDF is being made: a folder left here is from a worker that was killed
			// before it could clean up (the lock dies with its process).
			$left = glob($base . '/*', GLOB_ONLYDIR);
			foreach ($left === false ? [] : $left as $old) {
				self::remove($old);
			}

			if (!@mkdir($dir, 0700)) {
				throw new PdfException('Cannot create ' . $dir);
			}

			return $this->convert($dir, $person, $options, $pdf, $title);
		} finally {
			self::remove($dir);
			flock($lock, LOCK_UN);
			fclose($lock);
		}
	}

	/** A working folder with its files (the programs write no subfolders). */
	private static function remove(string $dir): void
	{
		$files = glob($dir . '/*');
		foreach ($files === false ? [] : $files as $file) {
			@unlink($file);
		}
		@rmdir($dir);
	}

	private function convert(string $dir, Person $person, PosterOptions $options, PdfOptions $pdf, string $title): string
	{
		$trim = $pdf->trim();
		file_put_contents($dir . '/poster.svg', $this->poster->render($person, $options, trim: $trim)->svg);
		$this->runner->run(
			[(string) $this->tools->rsvg, '--format=pdf', '--output=' . $dir . '/rgb.pdf', $dir . '/poster.svg'],
			self::Timeout,
		);
		// Without Ghostscript, rsvg-convert's PDF as it is (PdfTools allows that only for RGB without the trim).
		if ($this->tools->ghostscript === null) {
			return $this->read($dir . '/rgb.pdf');
		}

		if ($pdf->color === PdfColor::Rgb) {
			$prolog = $this->prolog->info($title, false)
				. ($trim->isNone() ? '' : $this->prolog->boxes($options->width(), $options->height(), $trim));
			file_put_contents($dir . '/prolog.ps', $prolog);
			$this->runner->run([
				...$this->ghostscript(),
				'-sColorConversionStrategy=LeaveColorUnchanged',
				'-o',
				$dir . '/poster.pdf',
				$dir . '/prolog.ps',
				$dir . '/rgb.pdf',
			], self::Timeout);

			return $this->read($dir . '/poster.pdf');
		}

		$icc = (string) $this->tools->icc;
		$pdfx = $this->writesPdfX4();
		$prolog = $this->prolog->info($title, $pdfx)
			. ($trim->isNone() ? '' : $this->prolog->boxes($options->width(), $options->height(), $trim));
		file_put_contents($dir . '/prolog.ps', $prolog . $this->prolog->outputIntent($icc));
		// The colours as operators in plain text first, so that the black and grey ones can be found.
		$this->runner->run([
			...$this->ghostscript(),
			'-dCompressPages=false',
			'-sColorConversionStrategy=LeaveColorUnchanged',
			'-o',
			$dir . '/plain.pdf',
			$dir . '/rgb.pdf',
		], self::Timeout);
		file_put_contents($dir . '/gray.pdf', $this->cmykPreparation->apply($this->read($dir . '/plain.pdf')));
		$this->runner->run([
			...$this->ghostscript(),
			...($pdfx ? ['-dPDFX=4'] : []),
			'-sColorConversionStrategy=CMYK',
			'-sProcessColorModel=DeviceCMYK',
			'-sOutputICCProfile=' . $icc,
			'--permit-file-read=' . $icc,
			'-o',
			$dir . '/poster.pdf',
			$dir . '/prolog.ps',
			$dir . '/gray.pdf',
		], self::Timeout);

		return $this->read($dir . '/poster.pdf');
	}

	private function writesPdfX4(): bool
	{
		$version = trim($this->runner->run([(string) $this->tools->ghostscript, '--version'], self::Timeout));

		return version_compare($version, self::PdfX4Since, '>=');
	}

	/** @return non-empty-list<string> */
	private function ghostscript(): array
	{
		return [
			(string) $this->tools->ghostscript,
			'-q',
			'-dSAFER',
			'-dBATCH',
			'-dNOPAUSE',
			'-sDEVICE=pdfwrite',
			'-dCompatibilityLevel=1.6',
			'-dAutoRotatePages=/None',
			// Plain objects and cross-reference table, which every print shop's software reads.
			'-dWriteObjStms=false',
			'-dWriteXRefStm=false',
		];
	}

	private function read(string $file): string
	{
		$content = @file_get_contents($file);
		if ($content === false || $content === '') {
			throw new PdfException('The PDF was not written: ' . basename($file));
		}

		return $content;
	}
}
