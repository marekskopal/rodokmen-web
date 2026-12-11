<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

use Closure;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Repository;

/**
 * Ancestors met more than once among a person's ancestors (pedigree collapse: the person descends from them along
 * two lines, e.g. when cousins married). In the order of Repository::ancestorGenerations() – generation by
 * generation, the father's side first – the first place of such an ancestor is the main one: only there are their
 * own ancestors drawn, every later place repeats them. All places of a repeated ancestor carry the same number,
 * which the charts write in a circle; a couple met again together shares one number.
 */
final readonly class AncestorRepeats
{
	/**
	 * @param array<int, array<int, true>> $drawn generation → indexes of the places a chart draws
	 * @param array<int, array<int, true>> $repeats generation → indexes of the places that repeat an earlier one
	 * @param array<int, array<int, int>> $marks generation → index → number, at every place of a repeated ancestor
	 * @param array<int, non-empty-list<string>> $marked number → the ancestors it marks, the father first
	 * @param array<string, int> $times how many places each repeated ancestor has
	 */
	private function __construct(
		private array $drawn,
		private array $repeats,
		private array $marks,
		private array $marked,
		private array $times,
	) {
	}

	/**
	 * @param array<int, array<int, ?string>> $generations from Repository::ancestorGenerations(), the person first (or
	 *     the known places only, Repository::ancestorPlaces())
	 */
	public static function of(array $generations): self
	{
		$drawn = [];
		$repeats = [];
		/** @var array<string, non-empty-list<array{int, int}>> $places */
		$places = [];
		foreach ($generations as $g => $row) {
			foreach ($row as $i => $slug) {
				if ($g > 0 && !self::grows($generations, $drawn, $repeats, $g - 1, intdiv($i, 2))) {
					continue;
				}

				$drawn[$g][$i] = true;
				if ($slug === null) {
					continue;
				}

				$repeats[$g][$i] = isset($places[$slug]) ? true : null;
				$places[$slug][] = [$g, $i];
			}
		}

		return new self($drawn, array_map(array_filter(...), $repeats), ...self::numbers($places));
	}

	/**
	 * Whether the ancestors of a place are drawn: the place itself is drawn and holds a known ancestor met there for
	 * the first time (a repeated one has them drawn at the first place).
	 *
	 * @param array<int, array<int, ?string>> $generations
	 * @param array<int, array<int, true>> $drawn
	 * @param array<int, array<int, ?true>> $repeats
	 */
	private static function grows(array $generations, array $drawn, array $repeats, int $g, int $i): bool
	{
		return isset($drawn[$g][$i]) && ($generations[$g][$i] ?? null) !== null && !isset($repeats[$g][$i]);
	}

	/**
	 * One number for the ancestors whose first places make a couple, numbered in the order of those places.
	 *
	 * @param array<string, non-empty-list<array{int, int}>> $places every place of every ancestor
	 * @return array{array<int, array<int, int>>, array<int, non-empty-list<string>>, array<string, int>} marks, marked, times
	 */
	private static function numbers(array $places): array
	{
		$couples = [];
		foreach ($places as $slug => $at) {
			if (count($at) > 1) {
				[$g, $i] = $at[0];
				// Generation and couple in one sortable key: a generation has fewer than 2^31 couples.
				$couples[$g * 2 ** 31 + intdiv($i, 2)][$i] = $slug;
			}
		}
		ksort($couples);

		$marks = [];
		$marked = [];
		$times = [];
		foreach (array_values($couples) as $n => $couple) {
			ksort($couple);
			$marked[$n + 1] = array_values($couple);
			foreach ($couple as $slug) {
				$times[$slug] = count($places[$slug]);
				foreach ($places[$slug] as [$g, $i]) {
					$marks[$g][$i] = $n + 1;
				}
			}
		}

		return [$marks, $marked, $times];
	}

	/**
	 * Whether a chart draws the place: the person, and every place above a drawn ancestor who is known and is not
	 * repeated – an empty one (null) where the ancestor is not known yet.
	 */
	public function drawn(int $g, int $i): bool
	{
		return isset($this->drawn[$g][$i]);
	}

	/** Whether the place repeats an ancestor drawn earlier, whose ancestors are drawn there. */
	public function isRepeat(int $g, int $i): bool
	{
		return isset($this->repeats[$g][$i]);
	}

	/** Number of the repeated ancestor at the place, or null for an ancestor met only once. */
	public function mark(int $g, int $i): ?int
	{
		return $this->marks[$g][$i] ?? null;
	}

	/** @return array<int, non-empty-list<string>> number → the ancestors it marks, the father first */
	public function marked(): array
	{
		return $this->marked;
	}

	/** At how many places the ancestor is drawn (1 for one who is not repeated). */
	public function times(string $slug): int
	{
		return $this->times[$slug] ?? 1;
	}

	/**
	 * What the numbers mean, for a legend: "Jan Novák a Marie Malá – předci dvakrát".
	 *
	 * @param ?Closure(string): string $name how a name is written (the poster's LabelOptions::name())
	 * @return array<int, string> number → note
	 */
	public function notes(Repository $repository, ?Closure $name = null): array
	{
		$notes = [];
		foreach ($this->marked as $number => $slugs) {
			$people = array_values(array_filter(array_map($repository->person(...), $slugs)));
			if ($people === []) {
				continue;
			}

			$times = array_map(fn (Person $person): int => $this->times($person->slug), $people);
			// A couple met a different number of times (one of them married again): each with their own count.
			$notes[$number] = count(array_unique($times)) === 1
				? self::note($people, $times[0], $name)
				: implode(
					', ',
					array_map(static fn (Person $person, int $count): string => self::note([$person], $count, $name), $people, $times),
				);
		}

		return $notes;
	}

	/**
	 * @param non-empty-list<Person> $people the ancestors one number marks
	 * @param int $times at how many places they are drawn
	 * @param ?Closure(string): string $name how a name is written
	 */
	private static function note(array $people, int $times, ?Closure $name): string
	{
		$names = array_map(static fn (Person $person): string => $name !== null ? $name($person->name) : $person->name, $people);
		$who = match (true) {
			count($people) > 1 => 'předci',
			$people[0]->isFemale() => 'předkyně',
			default => 'předek',
		};
		$count = match ($times) {
			2 => 'dvakrát',
			3 => 'třikrát',
			4 => 'čtyřikrát',
			default => $times . 'krát',
		};

		return implode(' a ', $names) . ' – ' . $who . ' ' . $count;
	}
}
