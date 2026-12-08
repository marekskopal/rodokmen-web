<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster;

/** Crop marks in the corners of the sheet: where the print shop cuts, drawn outside the bleed in black. */
final readonly class PosterCropMarks
{
	/** The marks of a sheet $width × $height mm whose corner is at the origin. */
	public function draw(int $width, int $height): string
	{
		$near = PosterTrim::MarkOffset;
		$far = PosterTrim::MarkOffset + PosterTrim::MarkLength;
		$path = '';
		foreach ([[0, -1], [$width, 1]] as [$x, $sx]) {
			foreach ([[0, -1], [$height, 1]] as [$y, $sy]) {
				// One line along each edge that meets in the corner, both pointing away from the sheet.
				$path .= sprintf('M%s %dH%s', self::number($x + $sx * $near), $y, self::number($x + $sx * $far))
					. sprintf('M%d %sV%s', $x, self::number($y + $sy * $near), self::number($y + $sy * $far));
			}
		}

		return sprintf(
			'<path class="pst-crop" d="%s" fill="none" stroke="#000000" stroke-width="%s"/>',
			$path,
			self::number(PosterTrim::MarkWidth),
		);
	}

	private static function number(float|int $value): string
	{
		return rtrim(rtrim(sprintf('%.3F', $value), '0'), '.');
	}
}
