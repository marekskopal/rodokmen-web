<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster;

use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\View\AncestorRepeats;
use Rodokmen\Site\View\View;

/**
 * Painted family tree of the poster, like the old ones on parchment: a grassy mound, a trunk with the person at
 * its foot, branches to every known ancestor, names on oval plaques, twigs with leaves and now and then an apple.
 * Measured in millimetres in a rectangle with its top left corner at 0,0. Every generation has its row; across
 * the width the known ancestors stand as close as their trees allow (PaintedLayout), unknown ones get no branch
 * and no place of their own.
 *
 * The tree is grown, not stamped: every branch bends its own way, is as thick as the number of ancestors it
 * carries (pipe model), plaques sit a little off their row, and all outlines are drawn with an unsteady hand
 * (PosterBrush). The chance behind it is seeded by the person (PosterRandom), so the same tree is drawn every
 * time. All vector shapes, no filters or pictures, so the PDF stays sharp at A0.
 */
final readonly class PosterPaintedTree
{
	/** Share of a ribbon's width and height that the text may take. */
	private const TextWidth = .76;

	/**
	 * Shares of an oval's width and height within which the text has to stay: inside its inner ring, which takes
	 * .88 of the width and .82 of the height (PaintedPlaque).
	 */
	private const OvalTextWidth = .84;

	private const OvalTextHeight = .78;

	private const RibbonTextHeight = .84;

	public function __construct(
		private PosterPeople $people,
		private View $view,
		private PosterBoxText $text,
		private PosterOvalText $ovalText,
		private PaintedLayout $layout,
		private PaintedLimbs $limbs,
		private PaintedWood $wood,
		private PaintedMeadow $meadow,
		private PaintedFoliage $foliage,
		private PaintedPlaque $plaque,
		private PosterMark $mark,
	) {
	}

	/**
	 * @param non-empty-list<list<?string>> $generations from Repository::ancestorGenerations(), the person first
	 * @param PaintedCorners $corners the bottom corners kept free for the legend and the heading
	 * @param list<Person> $descendants the person's descendants on the trunk below the person, the child first
	 */
	public function render(
		array $generations,
		PosterStyle $style,
		float $width,
		float $height,
		float $maxFont,
		PaintedCorners $corners = new PaintedCorners(),
		array $descendants = [],
		LabelOptions $labels = new LabelOptions(),
	): string
	{
		$random = self::random($generations);
		$count = count($descendants);
		$unit = $this->layout->unit(count($generations), $height, $count);
		$nodes = $this->layout->nodes($this->people->places($generations), $width, $height, $random, $count, $corners);
		$below = $this->layout->descendants($nodes, $descendants, $unit);
		[$cornerWidth, $cornerHeight] = $this->layout->corner(count($generations) - 1, $width, $height, $count);
		$space = new PaintedSpace(
			// The leaves keep off the descendants' ribbons too.
			[0 => array_merge($nodes[0] ?? [], $below)] + $nodes,
			$width,
			$height,
			$unit,
			$this->layout->top($height, $unit, $count),
			$cornerWidth,
			$cornerHeight,
			$corners,
		);

		$repeats = AncestorRepeats::of($generations);
		$trunk = $this->layout->trunk($width, $unit);
		$wood = $this->trunk($nodes[0][0] ?? null, $height, $trunk, $style, $random);
		$leaves = '';
		$plaques = '';
		foreach ($nodes as $g => $row) {
			// All plaques of a generation have the same size.
			$row = array_values($row);
			if ($row === []) {
				continue;
			}
			$text = $this->fit($row, $style, $maxFont, $labels);
			$leaf = min($unit * .2, $row[0]->w * .5);
			foreach ($row as $node) {
				$chance = $random->fork(sprintf('%d.%d', $g, $node->i));
				[$grown, $sprays] = $this->grow($node, $nodes, $leaf, $unit * .05, $space, $style, $chance);
				array_push($wood, ...$grown);
				$leaves .= $sprays;
				$plaques .= $this->plaque($node, $style, $chance->fork('plaque'))
					. $this->ovalText->write(
						$node->person,
						$g === 0 ? ' pst-root' : $this->people->textClass($node->person),
						$node->x,
						$node->y,
						$text,
					)
					// The number of a repeated ancestor on the top right edge of the plaque, clear of the name.
					. $this->mark->draw(
						$repeats->mark($g, $node->i),
						$node->x + $node->w * .4,
						$node->y - $node->h * .4,
						$text->size,
						$style,
					);
			}
		}

		$plaques .= $this->descendantPlaques($below, $style, $maxFont, $random, $labels);

		// Thin wood first, so that the thicker limb covers the joint.
		usort($wood, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
		// The mound lies under the trunk, as far as it fits on the sheet between the corners kept free.
		$half = $width * PaintedLayout::GroundWidth;
		$cx = max(
			$half + ($corners->left ? $cornerWidth : 0.0),
			min($width - $half - ($corners->right ? $cornerWidth : 0.0), $nodes[0][0]->x ?? $width / 2),
		);
		$rise = $height * PaintedLayout::GroundHeight * 1.1;
		$ground = $this->wood->ground($cx, $height, $half, $rise, $style, $random->fork('ground'))
			// Clear of the trunk; the roots are drawn over the flowers, as if they grew between them.
			. $this->meadow->draw(
				$cx,
				$height,
				$half,
				$rise,
				$nodes[0][0]->x ?? $cx,
				$trunk * 1.1,
				$space,
				$style,
				$random->fork('meadow'),
			);

		return $ground . implode('', array_column($wood, 1)) . $leaves . $plaques;
	}

	/**
	 * Where render() puts the name plaques.
	 *
	 * @param non-empty-list<list<?string>> $generations from Repository::ancestorGenerations(), the person first
	 * @param list<Person> $descendants the person's descendants on the trunk, as for render()
	 * @param PaintedCorners $corners the corners kept free, as for render()
	 * @return list<array{float, float, float, float}> x, y, width and height around every plaque
	 */
	public function plaques(
		array $generations,
		float $width,
		float $height,
		array $descendants = [],
		PaintedCorners $corners = new PaintedCorners(),
	): array
	{
		$count = count($descendants);
		$nodes = $this->layout->nodes(
			$this->people->places($generations),
			$width,
			$height,
			self::random($generations),
			$count,
			$corners,
		);
		$nodes[] = $this->layout->descendants($nodes, $descendants, $this->layout->unit(count($generations), $height, $count));
		$rects = [];
		foreach ($nodes as $row) {
			foreach ($row as $node) {
				// The tails of a ribbon hang a little below its body (PaintedNode::covers()).
				$rects[] = [$node->x - $node->w / 2, $node->y - $node->h / 2, $node->w, $node->h * ($node->ribbon ? 1.2 : 1.0)];
			}
		}

		return $rects;
	}

	/**
	 * Room for the legend or the heading: width and height of each free corner beside the mound (render()'s
	 * $corners).
	 *
	 * @return array{float, float}
	 */
	public function corner(int $depth, float $width, float $height, int $descendants = 0): array
	{
		return $this->layout->corner($depth, $width, $height, $descendants);
	}

	/**
	 * The descendants' ribbons in the person's colour, their names all of one size.
	 *
	 * @param list<PaintedNode> $below
	 */
	private function descendantPlaques(array $below, PosterStyle $style, float $maxFont, PosterRandom $random, LabelOptions $labels): string
	{
		if ($below === []) {
			return '';
		}

		// Their plaques are like the person's: a ribbon, or an oval where the person has one.
		$text = $this->fit($below, $style, $maxFont, $labels);
		$out = '';
		foreach ($below as $node) {
			$out .= $this->plaque($node, $style, $random->fork(sprintf('descendant%d', -$node->i)))
				. $this->ovalText->write($node->person, ' pst-root', $node->x, $node->y, $text);
		}

		return $out;
	}

	/**
	 * One size of the names for plaques of the same size, on ribbons or on ovals as the first of them.
	 *
	 * @param non-empty-list<PaintedNode> $nodes
	 */
	private function fit(array $nodes, PosterStyle $style, float $maxFont, LabelOptions $labels): BoxText
	{
		[$w, $h] = [$nodes[0]->w, $nodes[0]->h];
		$people = array_map(static fn (PaintedNode $node): Person => $node->person, $nodes);

		return $nodes[0]->ribbon
			? $this->text->fit($people, $w * self::TextWidth, $h * self::RibbonTextHeight, $maxFont, $labels)
			: $this->ovalText->fit($people, $style, $w, $h, $maxFont, self::OvalTextWidth, self::OvalTextHeight, $labels);
	}

	/**
	 * What grows from an ancestor: the branches to the known parents with their twigs, or the twigs of a tip.
	 *
	 * @param array<int, array<int, PaintedNode>> $nodes
	 * @return array{list<array{float, string}>, string} wood (thickness and drawing) and leaves
	 */
	private function grow(
		PaintedNode $node,
		array $nodes,
		float $leaf,
		float $grain,
		PaintedSpace $space,
		PosterStyle $style,
		PosterRandom $random,
	): array
	{
		$wood = [];
		$leaves = '';
		foreach ($this->branches($node, $nodes, $random) as $k => $limb) {
			$wood[] = [$limb->thickness(), $this->wood->limb($limb, $style, $random->fork('wood' . $k), $grain)];
			[$twigs, $sprays] = $this->twigs($limb, $leaf, $space, $style, $random->fork('twigs' . $k));
			array_push($wood, ...$twigs);
			$leaves .= $sprays;
		}
		if ($node->g > 0) {
			// A tuft of leaves peeping from behind the top edge of the plaque.
			$leaves .= $this->foliage->spray(
				$node->x + $random->float(-.3, .3) * $node->w,
				$node->y - $node->h * .3,
				-90 + $random->float(-30, 30),
				$leaf + $node->h * .3,
				$space,
				$style,
				$random->fork('tuft'),
				behind: true,
			);
		}
		if ($node->tip && $node->g > 0) {
			[$twigs, $sprays] = $this->crown($node, $leaf, $space, $style, $random->fork('crown'));
			array_push($wood, ...$twigs);
			$leaves .= $sprays;
		}

		return [$wood, $leaves];
	}

	/**
	 * Branches from an ancestor to the known parents.
	 *
	 * @param array<int, array<int, PaintedNode>> $nodes
	 * @return list<PaintedLimb>
	 */
	private function branches(PaintedNode $node, array $nodes, PosterRandom $random): array
	{
		$limbs = [];
		foreach ([2 * $node->i, 2 * $node->i + 1] as $k => $i) {
			$parent = $nodes[$node->g + 1][$i] ?? null;
			if ($parent === null) {
				continue;
			}

			$limbs[] = $this->limbs->branch($node, $parent, $random->fork('branch' . $k));
		}

		return $limbs;
	}

	/**
	 * Trunk and roots.
	 *
	 * @return list<array{float, string}> thickness and drawing
	 */
	private function trunk(?PaintedNode $root, float $height, float $trunk, PosterStyle $style, PosterRandom $random): array
	{
		if ($root === null) {
			return [];
		}

		$foot = $height * (1 - PaintedLayout::GroundHeight * .5);
		$grain = $trunk * .2;
		$wood = [];
		foreach ([-1, 1, -1, 1, $random->side()] as $k => $side) {
			$limb = $this->limbs->root(
				$root->x,
				$foot,
				$side,
				$trunk,
				$height * PaintedLayout::GroundHeight * .3,
				$random->fork('root' . $k),
			);
			$wood[] = [$limb->thickness(), $this->wood->limb($limb, $style, $random->fork('rootwood' . $k), $grain)];
		}
		$limb = $this->limbs->trunk($root->x, $foot, $root->y, $trunk, $random->fork('trunk'));
		$wood[] = [$limb->thickness() * 10, $this->wood->limb($limb, $style, $random->fork('trunkwood'), $grain)];

		return $wood;
	}

	/**
	 * Up to three twigs with leaves growing from a branch.
	 *
	 * @return array{list<array{float, string}>, string} wood (thickness and drawing) and leaves
	 */
	private function twigs(PaintedLimb $limb, float $leaf, PaintedSpace $space, PosterStyle $style, PosterRandom $random): array
	{
		$wood = [];
		$leaves = '';
		$count = $random->int(1, 3);
		for ($k = 0; $k < $count; $k++) {
			$t = $random->float(.3, .78);
			$angle = $limb->angleAt($t) + $random->side() * $random->float(30, 65);
			$twig = $this->limbs->twig(
				$limb->at($t),
				$angle,
				$leaf * $random->float(.9, 1.6),
				min($limb->widthAt($t) * .4, $leaf * .12),
				$random,
			);
			[$x, $y] = $twig->at(1);
			if (!$space->free($x, $y)) {
				continue;
			}

			$wood[] = [$twig->thickness(), $this->wood->limb($twig, $style, $random, $leaf)];
			$leaves .= $this->foliage->spray($x, $y, $twig->angleAt(1), $leaf, $space, $style, $random);
		}

		return [$wood, $leaves];
	}

	/**
	 * Twigs with leaves above the plaque of an ancestor whose parents are not known: a tip of the tree.
	 *
	 * @return array{list<array{float, string}>, string} wood (thickness and drawing) and leaves
	 */
	private function crown(PaintedNode $node, float $leaf, PaintedSpace $space, PosterStyle $style, PosterRandom $random): array
	{
		$wood = [];
		$leaves = '';
		$count = $random->int(2, 3);
		for ($k = 0; $k < $count; $k++) {
			$angle = -90 + ($k - ($count - 1) / 2) * 55 + $random->float(-12, 12);
			$start = [$node->x + cos(deg2rad($angle)) * $node->w * .3, $node->y];
			$reach = hypot(cos(deg2rad($angle)) * $node->w * .2, sin(deg2rad($angle)) * $node->h * .5);
			$twig = $this->limbs->twig(
				$start,
				$angle,
				$reach + $leaf * $random->float(.5, .9),
				min($node->girth * .6, $leaf * .12),
				$random,
			);
			[$x, $y] = $twig->at(1);
			if (!$space->free($x, $y)) {
				continue;
			}

			$wood[] = [$twig->thickness(), $this->wood->limb($twig, $style, $random, $leaf)];
			$leaves .= $this->foliage->spray($x, $y, $angle, $leaf, $space, $style, $random);
		}

		return [$wood, $leaves];
	}

	/**
	 * The chance behind the tree, seeded by its person.
	 *
	 * @param non-empty-list<list<?string>> $generations
	 */
	private static function random(array $generations): PosterRandom
	{
		return new PosterRandom('painted-tree|' . ($generations[0][0] ?? ''));
	}

	private function plaque(PaintedNode $node, PosterStyle $style, PosterRandom $random): string
	{
		if ($node->g === 0) {
			return $node->ribbon
				? $this->plaque->ribbon($node, $style->accent(), 1, $style->accent(), $style, $random)
				: $this->plaque->root($node, $style, $random);
		}

		// Men in shades of blue, women in shades of old rose: the colour tells them apart at a glance.
		$color = $this->people->isUnknown($node->person)
			? $style->empty()
			: $this->view->e($style->tint($this->people->sexShade($node->person, $node->g, $node->i)));
		$wash = $this->people->isUncertain($node->person) ? .1 : .19;

		return $node->ribbon
			? $this->plaque->ribbon($node, $color, $wash, null, $style, $random)
			: $this->plaque->draw($node, $color, $wash, $style, $random);
	}
}
