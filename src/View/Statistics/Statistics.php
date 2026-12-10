<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Statistics;

use Rodokmen\Site\Data\Model\Evidence;
use Rodokmen\Site\Data\Model\Family;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\View\Timeline;

/**
 * Statistics of the family for /statistiky, computed from the exported ancestors: how long they lived, how old they
 * married, how many children the families had and how complete the research is. Names and trades: MostCommon.
 */
final readonly class Statistics
{
	/** Ages outside these bounds are mistakes in the data, not a long life or an early marriage. */
	private const MaxAge = 110;

	private const MinMarriageAge = 12;

	private const MaxMarriageAge = 80;

	/** A year that is only a bound ("1680 – před 1740", "po 1700 – 1760"): no exact age can be read from it. */
	private const Bound = '/(?<!\p{L})(?:před|po)\s/u';

	/** Families with this many children or more share the last bar. */
	public const MaxChildren = 10;

	public function __construct(private Repository $repository, private Timeline $timeline)
	{
	}

	/**
	 * Age at death by the century of birth, the oldest century first; lifespans with a bound ("před 1740") are left
	 * out.
	 *
	 * @return list<Distribution>
	 */
	public function lifespans(): array
	{
		$ages = [];
		foreach ($this->repository->people() as $person) {
			$born = $person->birthYear();
			$died = $person->deathYear();
			if (
				$born !== null
				&& $died !== null
				&& $died - $born >= 0
				&& $died - $born <= self::MaxAge
				&& preg_match(self::Bound, $person->y) !== 1
			) {
				$ages[self::century($born)][] = $died - $born;
			}
		}

		ksort($ages);
		$rows = [];
		foreach ($ages as $century => $values) {
			$distribution = Distribution::of(self::centuryLabel($century), $values);
			if ($distribution !== null) {
				$rows[] = $distribution;
			}
		}

		return $rows;
	}

	/**
	 * Age at the first marriage of men and of women by the century of birth, the oldest century first.
	 *
	 * @return list<SexDistributions>
	 */
	public function marriageAges(): array
	{
		$ages = [];
		foreach ($this->repository->people() as $person) {
			$born = $person->birthYear();
			$married = $this->firstMarriage($person);
			if (
				$born !== null
				&& $married !== null
				&& $married - $born >= self::MinMarriageAge
				&& $married - $born <= self::MaxMarriageAge
			) {
				$ages[self::century($born)][$person->isFemale() ? 'F' : 'M'][] = $married - $born;
			}
		}

		ksort($ages);
		$rows = [];
		foreach ($ages as $century => $bySex) {
			$label = self::centuryLabel($century);
			$rows[] = new SexDistributions(
				$label,
				Distribution::of($label, $bySex['M'] ?? []),
				Distribution::of($label, $bySex['F'] ?? []),
			);
		}

		return $rows;
	}

	/**
	 * Number of families by their known children (the ancestor and the full siblings found), from one child to
	 * MaxChildren and more; empty without families.
	 *
	 * @return list<Count>
	 */
	public function childrenCounts(): array
	{
		$families = [];
		foreach ($this->repository->families() as $family) {
			$n = min(self::MaxChildren, self::childrenOf($family));
			$families[$n] = ($families[$n] ?? 0) + 1;
		}

		if ($families === []) {
			return [];
		}

		$rows = [];
		for ($n = 1; $n <= max(array_keys($families)); $n++) {
			$rows[] = new Count($n === self::MaxChildren ? $n . '+' : (string) $n, $families[$n] ?? 0);
		}

		return $rows;
	}

	/**
	 * Every generation of ancestors from the parents to the oldest one in the tree: how many of its 2^n slots hold
	 * an ancestor, by how they are documented.
	 *
	 * @return list<GenerationCompleteness>
	 */
	public function completeness(): array
	{
		$empty = array_fill_keys(array_map(static fn (Evidence $e): string => $e->value, Evidence::cases()), 0);
		$byGeneration = [];
		foreach ($this->repository->people() as $person) {
			if ($person->gen >= 1) {
				$byGeneration[$person->gen] ??= $empty;
				$byGeneration[$person->gen][$person->st->value]++;
			}
		}

		if ($byGeneration === []) {
			return [];
		}

		$rows = [];
		for ($gen = 1; $gen <= max(array_keys($byGeneration)); $gen++) {
			$rows[] = new GenerationCompleteness($gen, 2 ** $gen, $byGeneration[$gen] ?? $empty);
		}

		return $rows;
	}

	/** First year of a century (1746 → 1700). */
	public static function century(int $year): int
	{
		return intdiv($year, 100) * 100;
	}

	/** Years of a century, e.g. "1700–1799". */
	public static function centuryLabel(int $century): string
	{
		return $century . '–' . ($century + 99);
	}

	/**
	 * Year of the person's first marriage among the facts ("× 20. 6. 1919 Holice, …"), or null. Only the date before
	 * the partner counts: an undated marriage ("× Holice, Josefa Pokorná (* 1895)") has none.
	 */
	private function firstMarriage(Person $person): ?int
	{
		$years = [];
		foreach ($person->facts as $fact) {
			$date = $this->timeline->factDate(preg_split('/[,(]/u', $fact, 2)[0] ?? $fact);
			if ($date !== null && $this->timeline->fact($fact)['type'] === 'marriage') {
				$years[] = $date[0];
			}
		}

		return $years === [] ? null : min($years);
	}

	private static function childrenOf(Family $family): int
	{
		return max(1, count($family->children) + count($family->otherChildren()));
	}
}
