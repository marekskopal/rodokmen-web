<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster;

/**
 * What a print shop needs around the sheet: the bleed (the paper colour drawn 3 mm past the edge, so that no white
 * line is left after cutting) and crop marks outside it. The sheet itself keeps its size (1:1); the page grows.
 */
final readonly class PosterTrim
{
	/** Bleed past every edge of the sheet, in millimetres. */
	public const Bleed = 3.0;

	/** Crop marks start this far from the edge of the sheet (clear of the bleed) and are this long. */
	public const MarkOffset = 3.0;

	public const MarkLength = 5.0;

	/** Room around the sheet for the crop marks. */
	public const Slug = 10.0;

	/** Thickness of the crop marks: 0.25 pt, the usual hairline of a print shop. */
	public const MarkWidth = .25 * 25.4 / 72;

	public function __construct(public bool $bleed = false, public bool $marks = false)
	{
	}

	/** How far the page reaches past every edge of the sheet (mm). */
	public function outset(): float
	{
		return match (true) {
			$this->marks => self::Slug,
			$this->bleed => self::Bleed,
			default => 0.0,
		};
	}

	/** How far the paper is drawn past every edge of the sheet (mm). */
	public function bleedSize(): float
	{
		return $this->bleed ? self::Bleed : 0.0;
	}

	public function isNone(): bool
	{
		return !$this->bleed && !$this->marks;
	}
}
