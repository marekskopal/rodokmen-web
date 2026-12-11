<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

use Rodokmen\Site\Data\Model\Evidence;
use Rodokmen\Site\Data\Model\Line;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Repository;

/**
 * 360° ancestor fan chart as inline SVG: the person in the centre, every ring one generation older,
 * the father's side on the left, the mother's side on the right. Ported from the skill's tools/fan_chart.py,
 * but drawn for any person and coloured through CSS classes so that it follows the light/dark theme.
 */
final readonly class FanChart
{
	public const DefaultDepth = 10;

	public const MaxDepth = 12;

	/** Width of each ring in SVG units; index 0 is the radius of the centre circle. */
	private const RingWidths = [240, 200, 210, 230, 220, 280, 260, 230, 140, 120, 110, 110, 110];

	/** Generations up to this one are written along the arcs, older ones along the radius. */
	private const LastArcGeneration = 4;

	/** Font sizes [name, years] of generations written along the arcs. */
	private const ArcFont = [1 => [40.0, 30.0], 2 => [34.0, 27.0], 3 => [30.0, 24.0], 4 => [27.0, 22.0]];

	/** Font size limits [min, max] of generations written along the radius. */
	private const RadialFont = [
		5 => [15.0, 26.0],
		6 => [13.0, 22.0],
		7 => [11.0, 18.0],
		8 => [9.5, 14.0],
		9 => [8.5, 11.0],
		10 => [7.5, 9.0],
		11 => [6.5, 8.0],
		12 => [6.0, 7.0],
	];

	/** Room left free along the radius in generations written along the radius. */
	private const RadialPad = 22.0;

	/** Segment opacity by generation (older generations are paler). */
	private const Opacity = [1 => .6, 2 => .6, 3 => 1, 4 => .82, 5 => .68, 6 => .56, 7 => .45, 8 => .36, 9 => .28, 10 => .22, 11 => .19, 12 => .16];

	/** Colours of people outside any family line: father's side, mother's side. */
	public const SideColors = ['#C9A97C', '#8FAFC9'];

	private const Padding = 20;

	/** Number of hatch periods along the chart's radius. */
	private const HatchesPerRadius = 60;

	public function __construct(
		private Repository $repository,
		private View $view,
		private FanGeometry $geometry,
		private FanLabels $labels,
		private FanYears $years,
	) {
	}

	/** Number of generations above the person that the chart can show (at most MaxDepth). */
	public function availableDepth(Person $root): int
	{
		return count($this->repository->ancestorGenerations($root->slug, self::MaxDepth)) - 1;
	}

	public function render(Person $root, int $depth): string
	{
		$generations = $this->generations($root, $depth);
		$radius = array_sum(array_slice(self::RingWidths, 0, count($generations))) + self::Padding;

		// Uncertain ancestors are hatched: their colour still tells the family line, the paleness the generation.
		// The stripes grow with the chart so that they stay a few pixels wide on screen at any depth.
		$hatch = (int) round($radius / self::HatchesPerRadius);
		$defs = [sprintf(
			'<pattern id="fan-hatch" patternUnits="userSpaceOnUse" width="%1$d" height="%1$d" patternTransform="rotate(45)">'
			. '<rect class="fan-hatch" width="%2$d" height="%1$d"/></pattern>',
			$hatch,
			intdiv($hatch, 3),
		)];
		$repeats = AncestorRepeats::of($generations);
		$empty = [];
		$people = [$this->rootNode($root)];
		$marks = [];
		for ($g = 1; $g < count($generations); $g++) {
			foreach ($generations[$g] as $i => $slug) {
				// Draw a slot only where the child is known and not repeated (their ancestors are drawn at their
				// first place): an empty slot means "parent not found yet".
				if (!$repeats->drawn($g, $i)) {
					continue;
				}

				$person = $this->repository->person($slug);
				if ($person === null) {
					$empty[] = sprintf('<path class="fan-empty" d="%s" stroke-width="%s"/>', $this->sector($g, $i), $this->stroke($g));
					continue;
				}

				$mark = $repeats->mark($g, $i);
				$people[] = $this->personNode($person, $g, $i, $defs, $mark, $repeats->isRepeat($g, $i));
				$marks[] = $mark !== null ? $this->mark($mark, $g, $i, $g === count($generations) - 1) : '';
			}
		}

		return sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" class="fan" viewBox="%d %d %d %d"',
			-$radius,
			-$radius,
			2 * $radius,
			2 * $radius,
		)
			. ' role="img" aria-label="Vějíř předků – ' . $this->view->e($root->name) . '">'
			. '<defs>' . implode('', $defs) . '</defs>'
			// The numbers of repeated ancestors over all the segments: on the edge of a ring they reach into the next one.
			. implode('', $empty) . implode('', $people) . implode('', $marks) . '</svg>';
	}

	/** The keys of the chart that the person's fan of $depth generations draws. */
	public function legend(Person $root, int $depth): FanLegend
	{
		$generations = $this->generations($root, $depth);
		$repeats = AncestorRepeats::of($generations);
		$drawn = [];
		$sides = false;
		$uncertain = false;
		$unknown = false;
		for ($g = 1; $g < count($generations); $g++) {
			foreach ($generations[$g] as $i => $slug) {
				if (!$repeats->drawn($g, $i)) {
					continue;
				}

				$person = $this->repository->person($slug);
				if ($person === null || $person->st === Evidence::Unknown) {
					$unknown = true;
					continue;
				}

				$uncertain = $uncertain || $person->st->isUncertain();
				if ($person->line === null) {
					$sides = true;
				} else {
					$drawn[$person->line] = true;
				}
			}
		}

		$lines = array_values(array_filter($this->repository->lines(), static fn (Line $line): bool => isset($drawn[$line->k])));

		return new FanLegend($lines, $sides, $uncertain, $unknown, $repeats->notes($this->repository));
	}

	public function shortYears(string $y): string
	{
		return $this->years->format($y);
	}

	private function rootNode(Person $root): string
	{
		$r = self::RingWidths[0];
		$years = $this->shortYears($root->y);
		$size = $this->geometry->fit($root->name, 2 * $r * .85, 44);

		return $this->link($root, $years)
			. sprintf('<circle class="fan-root" r="%d"/>', $r)
			. $this->labels->text('fan-t fan-t-root fan-t-name', -8, $size, $root->name)
			. ($years !== '' ? $this->labels->text('fan-t fan-t-root', 46, 34, $years) : '')
			. '</a>';
	}

	/**
	 * @param list<string> $defs
	 * @param ?int $mark number of a repeated ancestor
	 * @param bool $repeat whether the place repeats an ancestor drawn earlier
	 */
	private function personNode(Person $person, int $g, int $i, array &$defs, ?int $mark = null, bool $repeat = false): string
	{
		[$r0, $r1] = $this->radii($g);
		[$a0, $a1] = $this->angles($g, $i);
		$years = $this->shortYears($person->y);
		$style = match ($person->st) {
			Evidence::Unknown => ' fan-t-unk',
			Evidence::Probable, Evidence::ForeignTree => ' fan-t-prob',
			Evidence::Documented, Evidence::Family => '',
		};

		$text = $g <= self::LastArcGeneration
			? $this->labels->alongArc(sprintf('fp%d_%d', $g, $i), $this->arcLines($person, $g, $years, $style), $r0, $r1, $a0, $a1, $defs)
			: $this->labels->alongRadius(
				$person->name,
				$years,
				['fan-t fan-t-name' . $style, 'fan-t' . $style],
				$r0,
				$r1,
				$a0,
				$a1,
				self::RadialFont[$g],
				self::RadialPad,
			);

		$note = match (true) {
			$mark === null => '',
			$repeat => sprintf(' – ve vějíři vícekrát (%d), předci jsou u prvního výskytu', $mark),
			default => sprintf(' – ve vějíři vícekrát (%d)', $mark),
		};

		return $this->link($person, $years, $note, $mark) . $this->segment($person, $g, $i) . $text . '</a>';
	}

	/**
	 * The number of a repeated ancestor in the middle of the outer edge of their segment, between the places of their
	 * parents (only the first place has them); in the outermost ring inside the segment.
	 */
	private function mark(int $number, int $g, int $i, bool $outermost): string
	{
		[$r0, $r1] = $this->radii($g);
		[$a0, $a1] = $this->angles($g, $i);
		$size = max(8.0, min(28.0, ($r1 - $r0) * .14, deg2rad($a1 - $a0) * $r1 * .35));
		$radius = $size * (.8 + .3 * (strlen((string) $number) - 1));
		[$x, $y] = $this->geometry->point($outermost ? $r1 - $radius * 1.3 : $r1, ($a0 + $a1) / 2);

		return sprintf(
			'<g class="fan-mark" data-mark="%1$d"><circle cx="%2$.1f" cy="%3$.1f" r="%4$.1f" stroke-width="%5$.1f"/>'
			. '<text x="%2$.1f" y="%6$.1f" font-size="%7$.1f" text-anchor="middle">%1$d</text></g>',
			$number,
			$x,
			$y,
			$radius,
			$size * .12,
			$y + $size * .35,
			$size,
		);
	}

	/** @return non-empty-list<array{string, float, string}> */
	private function arcLines(Person $person, int $g, string $years, string $style): array
	{
		$lines = [];
		$line = $this->repository->lineByNumber($person->line);
		if ($line !== null && $line->root === $person->slug) {
			$lines[] = [mb_strtoupper($line->name), 21.0, 'fan-t fan-t-line'];
		}
		$lines[] = [$person->name, self::ArcFont[$g][0], 'fan-t fan-t-name' . $style];
		if ($years !== '') {
			$lines[] = [$years, self::ArcFont[$g][1], 'fan-t' . $style];
		}

		return $lines;
	}

	private function segment(Person $person, int $g, int $i): string
	{
		if ($person->st === Evidence::Unknown) {
			return sprintf('<path class="fan-seg-unk" d="%s" stroke-width="%s"/>', $this->sector($g, $i), $this->stroke($g));
		}

		$color = $person->line !== null
			? $this->repository->lineColor($person->line)
			: self::SideColors[($i >> $g - 1) & 1];
		$sector = $this->sector($g, $i);

		return sprintf(
			'<path class="fan-seg" d="%s" stroke-width="%s" style="--c:%s;--o:%.2f"/>',
			$sector,
			$this->stroke($g),
			$this->view->e($color),
			self::Opacity[$g],
		)
			. ($person->st->isUncertain() ? sprintf('<path class="fan-seg-weak" d="%s" fill="url(#fan-hatch)"/>', $sector) : '');
	}

	/** @return non-empty-list<list<?string>> */
	private function generations(Person $root, int $depth): array
	{
		return $this->repository->ancestorGenerations($root->slug, max(1, min(self::MaxDepth, $depth)));
	}

	private function link(Person $person, string $years, string $note = '', ?int $mark = null): string
	{
		return '<a class="fan-p" href="' . $this->view->e($this->view->personUrl($person->slug)) . '"'
			. ' data-name="' . $this->view->e($person->name) . '"'
			. ($mark !== null ? sprintf(' data-mark="%d"', $mark) : '') . '>'
			. '<title>' . $this->view->e(trim($person->name . ' ' . $years) . $note) . '</title>';
	}

	private function sector(int $g, int $i): string
	{
		[$r0, $r1] = $this->radii($g);
		[$a0, $a1] = $this->angles($g, $i);

		return $this->geometry->sector($r0, $r1, $a0, $a1);
	}

	/** @return array{float, float} inner and outer radius of the generation's ring */
	private function radii(int $g): array
	{
		$r0 = (float) array_sum(array_slice(self::RingWidths, 0, $g));

		return [$r0, $r0 + self::RingWidths[$g]];
	}

	/** @return array{float, float} start and end angle of the i-th ancestor in generation g (father's side first) */
	private function angles(int $g, int $i): array
	{
		$span = 360 / 2 ** $g;

		return [180 + $i * $span, 180 + ($i + 1) * $span];
	}

	private function stroke(int $g): string
	{
		return $g < 6 ? '3' : '1.6';
	}
}
