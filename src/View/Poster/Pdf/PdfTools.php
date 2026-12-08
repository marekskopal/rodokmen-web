<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster\Pdf;

use Rodokmen\Site\Config;
use const DIRECTORY_SEPARATOR;
use const PATH_SEPARATOR;

/**
 * The programs that make the poster's PDF on the server: rsvg-convert draws the SVG as a PDF (RGB), Ghostscript turns
 * it into CMYK with the ICC profile and adds the bleed. What is missing switches the PDF, or a part of it, off.
 */
final readonly class PdfTools
{
	/** Where the programs usually are when the web server's PATH is empty. */
	private const Directories = ['/usr/local/bin', '/usr/bin', '/bin', '/opt/homebrew/bin'];

	public ?string $rsvg;

	public ?string $ghostscript;

	public ?string $icc;

	public function __construct(Config $config)
	{
		$this->rsvg = self::program($config->pdfRsvg, 'rsvg-convert');
		$this->ghostscript = self::program($config->pdfGhostscript, 'gs');
		$this->icc = $config->pdfIcc !== '' && is_file($config->pdfIcc) && is_readable($config->pdfIcc) ? $config->pdfIcc : null;
	}

	/** The PDF can be made at all (RGB, without the bleed and the crop marks). */
	public function canRender(): bool
	{
		return $this->rsvg !== null;
	}

	/** The bleed and the crop marks need Ghostscript to set the boxes of the page. */
	public function canTrim(): bool
	{
		return $this->canRender() && $this->ghostscript !== null;
	}

	public function canCmyk(): bool
	{
		return $this->canTrim() && $this->icc !== null;
	}

	/** Whether the PDF can be made with these options. */
	public function supports(PdfOptions $options): bool
	{
		return match (true) {
			$options->color === PdfColor::Cmyk => $this->canCmyk(),
			$options->bleed || $options->marks => $this->canTrim(),
			default => $this->canRender(),
		};
	}

	/** The configured program, or the first one of the name in the PATH (or the usual directories). */
	private static function program(string $configured, string $name): ?string
	{
		if ($configured !== '') {
			return is_file($configured) && is_executable($configured) ? $configured : null;
		}

		$path = (string) getenv('PATH');
		$directories = $path !== '' ? explode(PATH_SEPARATOR, $path) : self::Directories;
		foreach ($directories as $directory) {
			$file = rtrim($directory, '/') . DIRECTORY_SEPARATOR . $name;
			if ($directory !== '' && is_file($file) && is_executable($file)) {
				return $file;
			}
		}

		return null;
	}
}
