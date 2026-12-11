<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster;

/**
 * The number of an ancestor met more than once (AncestorRepeats) in a small circle: at every place of the ancestor
 * on the poster and before its line in the legend.
 */
final readonly class PosterMark
{
	/** Radius of the circle of a one-digit number relative to the number's size, and what each further digit adds. */
	private const Radius = .8;

	private const DigitRadius = .3;

	/** The circle centred at $cx, $cy, the number $size millimetres large; nothing without a number. */
	public function draw(?int $number, float $cx, float $cy, float $size, PosterStyle $style): string
	{
		if ($number === null) {
			return '';
		}

		$ornate = $style->isOrnate();

		return sprintf(
			'<circle cx="%.1f" cy="%.1f" r="%.2f" fill="%s" stroke="%s" stroke-width="%.2f"/>',
			$cx,
			$cy,
			$this->radius($number, $size),
			$style->paper(),
			$ornate ? PosterPigments::Vermilion : $style->ink(),
			$size * .1,
		)
			. sprintf(
				'<text class="pst-t pst-mark%s" x="%.1f" y="%.1f" font-size="%.1f" text-anchor="middle">%d</text>',
				$ornate ? ' pst-rubric' : '',
				$cx,
				$cy + $size * .35,
				$size,
				$number,
			);
	}

	public function radius(int $number, float $size): float
	{
		return $size * (self::Radius + self::DigitRadius * (strlen((string) $number) - 1));
	}
}
