<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster;

use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\View\FanGeometry;
use Rodokmen\Site\View\FanLabels;
use Rodokmen\Site\View\FanYears;
use Rodokmen\Site\View\View;
use const INF;

/**
 * Names and years in the boxes of the poster tree. All boxes of a generation write them the same way – across or
 * along the box, on one or two lines, whichever gives the larger letters to the name that needs the most room – and
 * with the same size, so that a generation looks even.
 */
final readonly class PosterBoxText
{
	/** Boxes write their text along themselves only when that gives letters this much larger. */
	public const AlongBonus = 1.15;

	/** Size of the years relative to the name when they have a line of their own. */
	public const YearsSize = .8;

	/** How far letters reach above and below their baseline, relative to their size. */
	public const Ascent = .78;

	public const Descent = .2;

	/** Baselines of the name and of the years on two lines, and of a single line, relative to the name's size. */
	private const NameBaseline = -.2;

	private const YearsBaseline = .77;

	private const LineBaseline = .35;

	public function __construct(private View $view, private FanGeometry $geometry, private FanLabels $labels, private FanYears $years,)
	{
	}

	/**
	 * @param list<Person> $people the ancestors of one generation, in boxes of $width × $height
	 * @param LabelOptions $labels how the names and years are written
	 */
	public function fit(array $people, float $width, float $height, float $maxFont, LabelOptions $labels = new LabelOptions()): BoxText
	{
		[$across, $acrossTwo] = $this->fitAlong($people, $width, $height, $labels);
		[$along, $alongTwo] = $this->fitAlong($people, $height, $width, $labels);

		return $along > $across * self::AlongBonus
			? new BoxText(min($maxFont, $along), $alongTwo, true, labels: $labels)
			: new BoxText(min($maxFont, $across), $acrossTwo, false, labels: $labels);
	}

	/** Name and years centred at $cx, $cy. */
	public function write(Person $person, string $class, float $cx, float $cy, BoxText $text): string
	{
		$size = $text->size;
		$years = $this->years->format($person->y, $text->labels->blanks);
		$name = $text->labels->name($person->name);
		$out = sprintf('<g transform="translate(%.1f,%.1f)%s">', $cx, $cy, $text->turned ? ' rotate(-90)' : '');
		if ($text->twoLines && $years !== '') {
			return $out
				. $this->labels->text('pst-t pst-name' . $class, $size * self::NameBaseline, $size, $name)
				. $this->labels->text('pst-t' . $class, $size * self::YearsBaseline, $size * self::YearsSize, $years)
				. '</g>';
		}

		return $out . sprintf(
			'<text class="pst-t pst-name%s" y="%.1f" text-anchor="middle" font-size="%.1f">%s%s</text></g>',
			$class,
			$size * self::LineBaseline,
			$size,
			$this->view->e($name),
			$years !== '' ? ' <tspan class="pst-years">' . $this->view->e($years) . '</tspan>' : '',
		);
	}

	/**
	 * The lines write() draws for the person at letters 1 high: their text, its size, and how far their letters
	 * reach from the middle across them (the name's tops above, the years' tails below, or both of a single line).
	 *
	 * @return list<array{string, float, float}>
	 */
	public function extents(Person $person, bool $twoLines, LabelOptions $labels = new LabelOptions()): array
	{
		$years = $this->years->format($person->y, $labels->blanks);
		$name = $labels->name($person->name);
		if ($twoLines && $years !== '') {
			return [
				[$name, 1.0, self::Ascent - self::NameBaseline],
				[$years, self::YearsSize, self::YearsBaseline + self::Descent * self::YearsSize],
			];
		}

		return [[trim($name . ' ' . $years), 1.0, max(self::LineBaseline + self::Descent, self::Ascent - self::LineBaseline)]];
	}

	/**
	 * Largest name size that fits every box with the text running along $length: two lines or one.
	 *
	 * @param list<Person> $people
	 * @return array{float, bool} font size, two lines
	 */
	private function fitAlong(array $people, float $length, float $cross, LabelOptions $labels): array
	{
		$room = $length * .9;
		[$one, $two] = [$cross * .7, $cross * .85 / (1 + self::YearsSize * 1.3)];
		foreach ($people as $person) {
			$years = $this->years->format($person->y, $labels->blanks);
			$written = $labels->name($person->name);
			$name = $this->geometry->fit($written, $room, INF);
			$one = min($one, $this->geometry->fit(trim($written . ' ' . $years), $room, INF));
			$two = min($two, $years === '' ? $name : min($name, $this->geometry->fit($years, $room, INF) / self::YearsSize));
		}

		return $two >= $one * .85 ? [$two, true] : [$one, false];
	}
}
