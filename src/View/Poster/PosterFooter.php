<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster;

use DateTimeImmutable;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\View\AncestorRepeats;
use Rodokmen\Site\View\FanGeometry;
use Rodokmen\Site\View\View;

/**
 * Footer of the poster in a free corner on the left or the right (a top one of the half fan): the legend of the family lines, the
 * heading of the poster and the date – the parts the visitor wants (PosterParts).
 */
final readonly class PosterFooter
{
	public function __construct(private Repository $repository, private View $view, private PosterMark $mark)
	{
	}

	/**
	 * As far as the visitor wants them: the family lines with their colours, the numbers of the ancestors met more
	 * than once and a note on uncertain ancestors (the legend), the heading of the poster and the date.
	 *
	 * @param non-empty-list<list<?string>> $generations the drawn ancestors
	 * @param string $heading the poster's heading, repeated beside the date
	 * @param bool $lines whether to list the family lines
	 * @return list<array{string, string, ?string, ?int}> [text, CSS class, colour, number of a repeated ancestor]
	 */
	public function rows(array $generations, PosterOptions $options, string $heading, bool $lines = true): array
	{
		$parts = $options->parts;
		$rows = $parts->legend() ? $this->legend($generations, $options, $lines) : [];
		$signature = array_filter([
			$parts->name() ? $heading : '',
			$parts->date() ? $options->style->date(new DateTimeImmutable()) : '',
		], static fn (string $part): bool => $part !== '');
		if ($signature !== []) {
			$rows[] = [implode(' · ', $signature), 'pst-t pst-muted', null, null];
		}

		return $rows;
	}

	/**
	 * The drawn family lines with their colours, the ancestors met more than once with their numbers and a note on
	 * uncertain ancestors.
	 *
	 * @param non-empty-list<list<?string>> $generations the drawn ancestors
	 * @param bool $lines whether to list the family lines
	 * @return non-empty-list<array{string, string, ?string, ?int}> [text, CSS class, colour, number of a repeated ancestor]
	 */
	private function legend(array $generations, PosterOptions $options, bool $lines): array
	{
		$style = $options->style;
		// The person is drawn in the accent colour, not in the colour of a family line.
		$drawn = [];
		foreach (array_merge(...array_slice($generations, 1)) as $slug) {
			$line = $this->repository->person($slug)?->line;
			if ($line !== null) {
				$drawn[$line] = true;
			}
		}

		$rows = [];
		foreach ($this->repository->lines() as $line) {
			if ($lines && isset($drawn[$line->k])) {
				$rows[] = ['rod ' . $line->name, 'pst-t', $style->tint($line->color), null];
			}
		}

		foreach (AncestorRepeats::of($generations)->notes($this->repository, $options->labels()->name(...)) as $number => $note) {
			$rows[] = [$note, 'pst-t', null, $number];
		}
		$rows[] = ['kurzívou pravděpodobní nebo nejistí předci', 'pst-t pst-prob pst-muted', null, null];

		return $rows;
	}

	/**
	 * Estimated width of the widest footer row, colour swatch or number included.
	 *
	 * @param list<array{string, string, ?string, ?int}> $rows
	 */
	public function width(array $rows, float $size): float
	{
		$width = 0.0;
		foreach ($rows as [$text, , $color, $mark]) {
			$width = max(
				$width,
				mb_strlen($text) * FanGeometry::GlyphWidth * $size + ($color !== null || $mark !== null ? $size * 1.5 : 0.0),
			);
		}

		return $width;
	}

	/**
	 * Footer rows in the top or bottom corner, right-aligned at $x (left-aligned with $left, the swatches first).
	 *
	 * @param list<array{string, string, ?string, ?int}> $rows
	 */
	public function draw(array $rows, float $size, float $x, float $edge, bool $top, PosterStyle $style, bool $left = false): string
	{
		$step = $size * 1.6;
		$y = $top ? $edge + $size : $edge - ($step * (count($rows) - 1));
		$out = '';
		foreach ($rows as [$text, $class, $color, $mark]) {
			$out .= $this->swatch($color, $mark, $left ? $x : $x - $size, $y, $size, $style);
			$textX = $color !== null || $mark !== null ? $x + ($left ? 1 : -1) * $size * 1.5 : $x;
			$out .= sprintf(
				'<text class="%s" x="%.1f" y="%.1f" font-size="%.1f" text-anchor="%s">%s</text>',
				$class,
				$textX,
				$y,
				$size,
				$left ? 'start' : 'end',
				$this->view->e($text),
			);
			$y += $step;
		}

		return $out;
	}

	/** The colour swatch of a family line, or the circled number of a repeated ancestor, from $x to the right. */
	private function swatch(?string $color, ?int $mark, float $x, float $y, float $size, PosterStyle $style): string
	{
		if ($color === null) {
			// As on the chart.
			return $this->mark->draw($mark, $x + $size * .5, $y - $size * .3, $size * .75, $style);
		}

		return sprintf(
			'<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="%.1f" fill="%s" fill-opacity=".66"/>',
			$x,
			$y - $size * .8,
			$size,
			$size,
			$size * .2,
			$this->view->e($color),
		);
	}
}
