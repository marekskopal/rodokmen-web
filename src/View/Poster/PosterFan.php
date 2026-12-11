<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster;

use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\View\AncestorRepeats;
use Rodokmen\Site\View\FanGeometry;
use Rodokmen\Site\View\FanLabels;
use Rodokmen\Site\View\FanYears;
use Rodokmen\Site\View\View;

/**
 * Ancestor fan of the poster, centred at 0,0 and measured in millimetres: a full circle (360°) or its upper half
 * (180°). Unlike the fan chart on the website, the rings and letters are sized for the given radius, so the text
 * stays as large as the paper allows.
 */
final readonly class PosterFan
{
	/** Radius of the centre circle relative to the width of a ring. */
	private const CentreWeight = 1.15;

	/** Width of the rings of generations 1 … LastArcGeneration (two or three lines along the arc) and of older ones. */
	private const ArcRingWeight = .9;

	private const RadialRingWeight = 1.0;

	/** Generations up to this one are written along the arc when their segments are wide enough. */
	private const LastArcGeneration = 4;

	public function __construct(
		private Repository $repository,
		private PosterPeople $people,
		private View $view,
		private FanGeometry $geometry,
		private FanLabels $labels,
		private FanYears $years,
		private PosterMark $mark,
	) {
	}

	/**
	 * @param non-empty-list<list<?string>> $generations from Repository::ancestorGenerations(), the person first
	 * @param list<string> $defs text paths, added to the SVG's defs
	 * @param LabelOptions $labels how the names and years are written
	 */
	public function render(
		array $generations,
		PosterStyle $style,
		float $radius,
		bool $half,
		array &$defs,
		LabelOptions $labels = new LabelOptions(),
	): string
	{
		$edges = $this->edges(count($generations) - 1, $radius);
		$stroke = min(.5, $edges[1] / self::CentreWeight * .012);

		$repeats = AncestorRepeats::of($generations);
		$last = count($generations) - 1;
		$out = '';
		$marks = '';
		foreach (array_slice($this->people->places($generations), 1, null, true) as $g => $row) {
			foreach ($row as $i => $person) {
				[$a0, $a1] = $this->angles($g, $i, $half);
				$sector = $this->geometry->sector($edges[$g], $edges[$g + 1], $a0, $a1);
				if ($person === null) {
					$out .= $this->path($sector, $style->empty(), 1.0, $style->paper(), $stroke);
					continue;
				}

				$out .= $this->segment($person, $style, $sector, $g, $i, $stroke)
					. $this->label($person, $g, $i, [$edges[$g], $edges[$g + 1], $a0, $a1], $defs, $labels);
				$mark = $repeats->mark($g, $i);
				if ($mark !== null) {
					$marks .= $this->mark($mark, [$edges[$g], $edges[$g + 1], $a0, $a1], $g === $last, $style);
				}
			}
		}

		// Over all the segments: a mark on the edge of a ring reaches into the next one.
		return $this->root($generations[0][0], $style, $edges[1], $half, $labels) . $out . $marks;
	}

	/**
	 * Radii of the ring edges: index 0 is the centre, index g + 1 the outer edge of generation g.
	 *
	 * @return non-empty-list<float>
	 */
	private function edges(int $depth, float $radius): array
	{
		$weights = [self::CentreWeight];
		for ($g = 1; $g <= $depth; $g++) {
			$weights[] = $g <= self::LastArcGeneration ? self::ArcRingWeight : self::RadialRingWeight;
		}
		$unit = $radius / array_sum($weights);
		$edges = [0.0];
		foreach ($weights as $weight) {
			$edges[] = $edges[count($edges) - 1] + $weight * $unit;
		}

		return $edges;
	}

	private function root(?string $slug, PosterStyle $style, float $r, bool $half, LabelOptions $labels): string
	{
		$person = $this->repository->person($slug);
		$name = $labels->name($person->name ?? '');
		$years = $this->years->format($person->y ?? '', $labels->blanks);

		if ($half) {
			$shape = sprintf('<path d="M%.1f,0 A%.1f,%.1f 0 0 1 %.1f,0 Z" fill="%s"/>', -$r, $r, $r, $r, $style->accent());
			[$nameY, $yearsY, $width] = [-$r * .42, -$r * .14, 2 * $r * .8];
		} else {
			$shape = sprintf('<circle r="%.1f" fill="%s"/>', $r, $style->accent());
			[$nameY, $yearsY, $width] = [-$r * .02, $r * .3, 2 * $r * .85];
		}

		return $shape
			. $this->labels->text('pst-t pst-name pst-root', $nameY, $this->geometry->fit($name, $width, $r * .26), $name)
			. ($years !== '' ? $this->labels->text('pst-t pst-root', $yearsY, $this->geometry->fit($years, $width, $r * .18), $years) : '');
	}

	private function segment(Person $person, PosterStyle $style, string $sector, int $g, int $i, float $stroke): string
	{
		if ($this->people->isUnknown($person)) {
			return $this->path($sector, $style->empty(), 1.0, $style->paper(), $stroke);
		}

		$opacity = max(.22, .66 - .04 * $g) * ($this->people->isUncertain($person) ? .6 : 1);

		return $this->path($sector, $style->tint($this->people->color($person, $g, $i)), $opacity, $style->paper(), $stroke);
	}

	/**
	 * @param array{float, float, float, float} $ring the inner and outer radius and the start and end angle
	 * @param list<string> $defs
	 */
	private function label(Person $person, int $g, int $i, array $ring, array &$defs, LabelOptions $labels): string
	{
		[$r0, $r1, $a0, $a1] = $ring;
		$width = $r1 - $r0;
		$years = $this->years->format($person->y, $labels->blanks);
		$style = $this->people->textClass($person);

		$arcLength = deg2rad($a1 - $a0) * ($r0 + $r1) / 2;
		if ($g > self::LastArcGeneration || $arcLength < $width * 1.2) {
			return $this->labels->alongRadius(
				$labels->name($person->name),
				$years,
				['pst-t pst-name' . $style, 'pst-t' . $style],
				$r0,
				$r1,
				$a0,
				$a1,
				[0.0, $width * .14],
				$width * .08,
			);
		}

		$name = $width * .2;
		$lines = [];
		$line = $this->repository->lineByNumber($person->line);
		if ($line !== null && $line->root === $person->slug) {
			$lines[] = [mb_strtoupper($line->name), $name * .6, 'pst-t pst-line'];
		}
		$lines[] = [$labels->name($person->name), $name, 'pst-t pst-name' . $style];
		if ($years !== '') {
			$lines[] = [$years, $name * .78, 'pst-t' . $style];
		}

		return $this->labels->alongArc(sprintf('pp%d_%d', $g, $i), $lines, $r0, $r1, $a0, $a1, $defs);
	}

	/**
	 * The number of a repeated ancestor in the middle of the outer edge of their segment, between the places of their
	 * parents (only the first place has them); in the outermost ring inside the segment, not to stick out of the fan.
	 *
	 * @param array{float, float, float, float} $ring the inner and outer radius and the start and end angle
	 */
	private function mark(int $number, array $ring, bool $outermost, PosterStyle $style): string
	{
		[$r0, $r1, $a0, $a1] = $ring;
		$size = min(($r1 - $r0) * .2, deg2rad($a1 - $a0) * $r1 * .35);
		$r = $outermost ? $r1 - $this->mark->radius($number, $size) * 1.3 : $r1;
		[$x, $y] = $this->geometry->point($r, ($a0 + $a1) / 2);

		return $this->mark->draw($number, $x, $y, $size, $style);
	}

	/** @return array{float, float} start and end angle of the i-th ancestor in generation g (father's side first) */
	private function angles(int $g, int $i, bool $half): array
	{
		// Angles stay positive: the labels decide by fmod(angle, 360) which way up the text goes.
		[$start, $sweep] = $half ? [270, 180] : [180, 360];
		$span = $sweep / 2 ** $g;

		return [$start + $i * $span, $start + ($i + 1) * $span];
	}

	private function path(string $d, string $fill, float $opacity, string $stroke, float $strokeWidth): string
	{
		return sprintf(
			'<path d="%s" fill="%s" fill-opacity="%.2f" stroke="%s" stroke-width="%.2f"/>',
			$d,
			$this->view->e($fill),
			$opacity,
			$stroke,
			$strokeWidth,
		);
	}
}
