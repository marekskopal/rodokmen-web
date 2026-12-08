<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster\Pdf;

use Rodokmen\Site\View\Poster\PosterTrim;

/**
 * PostScript that Ghostscript runs before the poster's PDF: the title of the document, the output intent of
 * PDF/X-4 with the CMYK profile (the printing condition the colours were made for) and the boxes of the page –
 * where the print shop cuts (TrimBox) and how far the paper reaches past it (BleedBox).
 */
final readonly class GhostscriptProlog
{
	/** Profiles of the FOGRA39 printing condition (offset on coated paper), recognised by the file name. */
	private const Fogra39 = '/fogra39|isocoated_v2/i';

	/** Points in a millimetre, the unit of the PDF. */
	private const Point = 72 / 25.4;

	/** @param string $title of the document (the info dictionary), required by PDF/X */
	public function info(string $title, bool $pdfx): string
	{
		return '[ ' . ($pdfx ? '/GTS_PDFXVersion (PDF/X-4) ' : '') . '/Title ' . self::text(
			$title,
		) . ' /Trapped /False /DOCINFO pdfmark' . "\n";
	}

	/** The output intent of PDF/X with the profile inside, for the printing condition of the profile. */
	public function outputIntent(string $icc): string
	{
		[$identifier, $condition, $info] = preg_match(self::Fogra39, basename($icc)) === 1
			? ['FOGRA39', 'Offset printing on coated paper according to ISO 12647-2:2004/Amd 1', 'Coated FOGRA39 (ISO 12647-2:2004)']
			: ['Custom', basename($icc), basename($icc)];

		return '[/_objdef {icc_PDFX} /type /stream /OBJ pdfmark' . "\n"
			. '[{icc_PDFX} << /N 4 >> /PUT pdfmark' . "\n"
			. '[{icc_PDFX} ' . self::string($icc) . ' (r) file /PUT pdfmark' . "\n"
			. '[/_objdef {OutputIntent_PDFX} /type /dict /OBJ pdfmark' . "\n"
			. '[{OutputIntent_PDFX} << /Type /OutputIntent /S /GTS_PDFX'
			. ' /OutputConditionIdentifier ' . self::string($identifier)
			. ' /OutputCondition ' . self::string($condition)
			. ' /Info ' . self::string($info)
			. ' /RegistryName (http://www.color.org) /DestOutputProfile {icc_PDFX} >> /PUT pdfmark' . "\n"
			. '[{Catalog} << /OutputIntents [ {OutputIntent_PDFX} ] >> /PUT pdfmark' . "\n";
	}

	/**
	 * TrimBox and BleedBox of every page, set when it ends (Ghostscript sets them to the whole page otherwise).
	 *
	 * @param int $width of the sheet without the trim, in millimetres
	 * @param int $height of the sheet without the trim, in millimetres
	 */
	public function boxes(int $width, int $height, PosterTrim $trim): string
	{
		$outset = $trim->outset();
		$box = static fn (float $grow): string => sprintf(
			'[%s %s %s %s]',
			self::points($outset - $grow),
			self::points($outset - $grow),
			self::points($outset + $width + $grow),
			self::points($outset + $height + $grow),
		);

		// EndPage gets the number of the page and the reason: 2 is the device being shut down, not a page.
		return '<< /EndPage { exch pop dup 2 ne { pop [ /TrimBox ' . $box(0.0) . ' /BleedBox ' . $box($trim->bleedSize())
			. ' /PAGE pdfmark true } { pop false } ifelse } >> setpagedevice' . "\n";
	}

	private static function points(float $millimetres): string
	{
		return rtrim(rtrim(sprintf('%.3F', $millimetres * self::Point + 0.0), '0'), '.');
	}

	/** A PostScript string of ASCII text, with the special characters escaped. */
	private static function string(string $text): string
	{
		return '(' . strtr($text, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']) . ')';
	}

	/** Any text as UTF-16 with a byte order mark, the text strings of PDF: a hex string, so nothing needs escaping. */
	private static function text(string $text): string
	{
		return '<FEFF' . strtoupper(bin2hex(mb_convert_encoding($text, 'UTF-16BE', 'UTF-8'))) . '>';
	}
}
