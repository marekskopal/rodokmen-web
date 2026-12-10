<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster;

/**
 * Which bottom corners beside the mound the painted tree keeps free: the footer's (the right one by default, the
 * left one when the footer goes left) and the heading's when it stands bottom left. The person then stands where the
 * mound fits between them (PaintedLayout), and no leaves grow there (PaintedSpace).
 */
final readonly class PaintedCorners
{
	public function __construct(public bool $left = false, public bool $right = true)
	{
	}

	/** Without the footer the right corner stays kept as it always was, unless the heading took the left one. */
	public static function of(PosterParts $parts): self
	{
		return new self(
			$parts->footerLeft() || $parts->headingBottom(),
			!$parts->footerLeft() && ($parts->footer() || !$parts->headingBottom()),
		);
	}

	/** Whether the point lies in a kept corner $width × $height of the area $areaWidth × $areaHeight. */
	public function covers(float $x, float $y, float $areaWidth, float $areaHeight, float $width, float $height): bool
	{
		return $y > $areaHeight - $height && (($this->left && $x < $width) || ($this->right && $x > $areaWidth - $width));
	}
}
