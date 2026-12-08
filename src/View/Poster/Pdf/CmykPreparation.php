<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster\Pdf;

/**
 * The PDF from rsvg-convert made ready for the conversion to CMYK:
 *
 * - Black and grey as grey. The ICC conversion makes an RGB black or grey of all four inks; small letters printed
 *   with four plates blur when they are not exactly on top of each other. A grey colour stays on the black plate.
 * - No RGB blending space of the transparency groups (cairo gives the page one): some Ghostscript versions (10.06)
 *   keep it, and PDF/X-4 for a CMYK press allows no RGB at all. Without it, the group blends in the output's colours.
 *
 * Works on a PDF with plain objects and page contents (Ghostscript's -dCompressPages=false -dWriteObjStms=false) and
 * keeps the length of everything it replaces, so that the offsets of the objects still hold.
 */
final readonly class CmykPreparation
{
	/** Colours whose channels differ by at most this much (9/255) are taken as grey: the simple style's ink differs by 8. */
	public const Tolerance = .035;

	/** "r g b rg" (fill) or "r g b RG" (stroke) as its own operator, between white space. */
	private const Operator = '/(?<=[\s])(\d*\.?\d+) (\d*\.?\d+) (\d*\.?\d+) (rg|RG)(?=\s)/';

	/** The blending colour space of a transparency group (/Group << /S /Transparency /CS /DeviceRGB >>). */
	private const GroupSpace = '#/CS\s*/DeviceRGB(?![A-Za-z])#';

	/** Throws PdfException when the PDF cannot be searched (a PCRE limit), rather than handing on an empty one. */
	public function apply(string $pdf): string
	{
		$pdf = self::checked(preg_replace_callback(
			self::GroupSpace,
			static fn (array $match): string => str_repeat(' ', strlen($match[0])),
			$pdf,
		));

		return self::checked(preg_replace_callback(self::Operator, static function (array $match): string {
			$red = (float) $match[1];
			$green = (float) $match[2];
			$blue = (float) $match[3];
			if (max($red, $green, $blue) - min($red, $green, $blue) > self::Tolerance) {
				return $match[0];
			}

			// Relative luminance of sRGB (Rec. 709), the grey the eye sees for the colour.
			$gray = rtrim(rtrim(sprintf('%.4F', .2126 * $red + .7152 * $green + .0722 * $blue), '0'), '.');

			return str_pad($gray . ' ' . ($match[4] === 'rg' ? 'g' : 'G'), strlen($match[0]));
		}, $pdf));
	}

	private static function checked(?string $pdf): string
	{
		if ($pdf === null) {
			throw new PdfException('Cannot prepare the PDF for CMYK: ' . preg_last_error_msg());
		}

		return $pdf;
	}
}
