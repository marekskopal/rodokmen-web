<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster;

/**
 * Where the heading or the footer of the poster goes: to the left or the right side of the sheet (the heading to its
 * top, the footer to its bottom), or nowhere. Only the heading may also go bottom left (PosterParts).
 */
enum PosterPlacement: string
{
	case Off = 'vypnuto';
	case Left = 'vlevo';
	case Right = 'vpravo';
	case BottomLeft = 'vlevo-dole';

	public function label(): string
	{
		return match ($this) {
			self::Off => 'vypnuto',
			self::Left => 'vlevo',
			self::Right => 'vpravo',
			self::BottomLeft => 'vlevo dole',
		};
	}

	/** The label in the heading's select box, where left and right mean the top corners beside the bottom left one. */
	public function headingLabel(): string
	{
		return match ($this) {
			self::Left => 'vlevo nahoře',
			self::Right => 'vpravo nahoře',
			self::Off, self::BottomLeft => $this->label(),
		};
	}
}
