<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Statistics;

use Rodokmen\Site\Data\Model\Evidence;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Export\FactParser;

/** The most common given names and trades of the ancestors, for /statistiky. */
final readonly class MostCommon
{
	public const TopNames = 5;

	public const TopTrades = 15;

	public function __construct(private Repository $repository)
	{
	}

	/**
	 * The most common given names of men and women by the century of birth, the oldest century first. Only the first
	 * given name counts ("Jan Nepomuk" is a Jan); ancestors of unknown identity are left out.
	 *
	 * @return list<NameCentury>
	 */
	public function names(): array
	{
		$names = [];
		foreach ($this->repository->people() as $person) {
			$born = $person->birthYear();
			$name = self::givenName($person);
			if ($born === null || $name === null) {
				continue;
			}

			$sex = $person->isFemale() ? 'F' : 'M';
			$names[Statistics::century($born)][$sex][$name] = ($names[Statistics::century($born)][$sex][$name] ?? 0) + 1;
		}

		ksort($names);
		$rows = [];
		foreach ($names as $century => $bySex) {
			$rows[] = new NameCentury(
				Statistics::centuryLabel($century),
				self::top($bySex['M'] ?? [], self::TopNames),
				self::top($bySex['F'] ?? [], self::TopNames),
			);
		}

		return $rows;
	}

	/**
	 * The most common trades and social standings among the facts (FactParser::trade()), each counted once per
	 * ancestor.
	 *
	 * @return list<Count>
	 */
	public function trades(): array
	{
		$trades = [];
		foreach ($this->repository->people() as $person) {
			$own = [];
			foreach ($person->facts as $fact) {
				$trade = FactParser::trade($fact);
				if ($trade !== null) {
					$own[mb_strtolower($trade)] = true;
				}
			}

			foreach (array_keys($own) as $trade) {
				$trades[$trade] = ($trades[$trade] ?? 0) + 1;
			}
		}

		return self::top($trades, self::TopTrades);
	}

	/** The first given name in its usual form ("Jan"), or null for an unknown one ("N. N.", "?", "Neznámý"). */
	private static function givenName(Person $person): ?string
	{
		if ($person->st === Evidence::Unknown) {
			return null;
		}

		$first = explode(' ', FactParser::name($person->name)[0], 2)[0];

		return preg_match('/^\p{Lu}\p{Ll}+$/u', $first) === 1 ? $first : null;
	}

	/**
	 * The most common items, then by name.
	 *
	 * @param array<string|int, int> $counts
	 * @return list<Count>
	 */
	private static function top(array $counts, int $limit): array
	{
		$rows = [];
		foreach ($counts as $label => $n) {
			$rows[] = new Count((string) $label, $n);
		}

		usort($rows, static fn (Count $a, Count $b): int => [$b->n, $a->label] <=> [$a->n, $b->label]);

		return array_slice($rows, 0, $limit);
	}
}
