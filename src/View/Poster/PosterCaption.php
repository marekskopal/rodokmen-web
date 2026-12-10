<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster;

use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\View\View;

/**
 * The poster's title as the visitor wants it: the heading (their own, or the family of the person), the subtitle with
 * the person and the number of generations, measured and drawn in its corner – top left, top right or bottom left
 * (PosterParts) – by PosterTitle.
 */
final readonly class PosterCaption
{
	public function __construct(private PosterHeading $headings, private PosterTitle $title, private View $view)
	{
	}

	/** Height of the heading and the subtitle written with the heading size $size, without the scroll. */
	public function height(Person $root, PosterOptions $options, float $size): float
	{
		return $this->title->height($size, $this->subtitle($root, $options) !== '');
	}

	/**
	 * Size of the heading that fits into a corner beside the chart (its width is fitted by PosterTitle itself).
	 *
	 * @param array{float, float} $corner width and height of the corner
	 */
	public function cornerSize(Person $root, PosterOptions $options, float $margin, float $size, array $corner): float
	{
		// The height grows with the size, the scroll's padding a little less: twice is close enough.
		for ($try = 0; $try < 2; $try++) {
			$height = $this->extent($root, $options, $margin, $size, $corner[0])[1];
			if ($height <= $corner[1] * .9) {
				break;
			}
			$size *= $corner[1] * .9 / $height;
		}

		return $size;
	}

	/**
	 * Heading (the visitor's, or the family of the person) and the subtitle in the top left or top right corner of the
	 * area $areaWidth wide, or bottom left on its bottom edge $bottom, fitted to $available.
	 */
	public function draw(
		Person $root,
		PosterOptions $options,
		float $margin,
		float $size,
		float $available,
		float $areaWidth,
		float $bottom = 0.0,
	): string
	{
		if (!$options->parts->heading()) {
			return '';
		}

		$heading = $this->heading($root, $options);
		$subtitle = $this->subtitle($root, $options);
		$left = $options->parts->headingRight()
			? $margin + $areaWidth - $this->title->width($options->style, $heading, $subtitle, $size, $available)
			: $margin;
		$top = $options->parts->headingBottom()
			? $bottom - $this->extent($root, $options, $margin, $size, $available)[1]
			: $margin;

		return $this->title->draw(
			$options->style,
			$heading,
			$subtitle,
			$left,
			$top,
			$size,
			$available,
			$this->pad($size, $margin),
			new PosterRandom('title|' . $root->slug),
		);
	}

	/**
	 * Width and height of the title fitted to $available (PosterTitle::extent()).
	 *
	 * @return array{float, float}
	 */
	public function extent(Person $root, PosterOptions $options, float $margin, float $size, float $available): array
	{
		return $this->title->extent(
			$options->style,
			$this->heading($root, $options),
			$this->subtitle($root, $options),
			$size,
			$available,
			$this->pad($size, $margin),
		);
	}

	public function heading(Person $root, PosterOptions $options): string
	{
		return $options->title !== '' ? $options->title : $this->headings->of($root);
	}

	/** The person and the number of generations, as far as the visitor wants them; empty without either. */
	public function subtitle(Person $root, PosterOptions $options): string
	{
		return implode(' · ', array_filter([
			$options->parts->person() ? 'Předci osoby ' . $options->labels()->name($root->name) : '',
			$options->parts->generations() ? $this->view->plural($options->depth, 'generace', 'generace', 'generací') : '',
		], static fn (string $part): bool => $part !== ''));
	}

	/** The scroll's rolls reach 1.3 × the padding into the margin, clear of the corner medallion (PosterBorder::Corner). */
	private function pad(float $size, float $margin): float
	{
		return min($size * .4, $margin * .22);
	}
}
