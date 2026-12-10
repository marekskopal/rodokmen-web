<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster;

/** How the ancestors are arranged on the poster. */
enum PosterLayout: string
{
	case Fan = 'vejir';
	case HalfFan = 'pulvejir';
	case Tree = 'strom';
	case TreeRight = 'strom-vpravo';
	case PaintedTree = 'maleny-strom';

	public function label(): string
	{
		return match ($this) {
			self::Fan => 'Vějíř 360°',
			self::HalfFan => 'Půlvějíř 180°',
			self::Tree => 'Strom (předci nahoře)',
			self::TreeRight => 'Strom zleva doprava',
			self::PaintedTree => 'Malovaný strom',
		};
	}

	/**
	 * Whether the chart leaves a corner bottom left for the heading beside the one of the footer: not the half fan,
	 * which stands on the whole bottom edge, nor the tree from left to right, whose person takes the left side.
	 */
	public function hasBottomCorners(): bool
	{
		return $this !== self::HalfFan && $this !== self::TreeRight;
	}

	public function isFan(): bool
	{
		return $this === self::Fan || $this === self::HalfFan;
	}
}
