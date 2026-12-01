<?php

declare(strict_types=1);

namespace Rodokmen\Site\Share;

use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\Year;

/**
 * Guesses whether a person may still be living; the exported data have no such flag. A person may be living when no
 * death is known and they were born less than Years ago. Without a known year of birth it is estimated from the
 * nearest descendant with one (GenerationYears per generation); when there is none at all, the person counts as
 * possibly living – a wrong guess here only hides details, the other way round it would show them.
 */
final readonly class LivingGuard
{
	public const Years = 100;

	public const GenerationYears = 25;

	public function __construct(private Repository $repository)
	{
	}

	public function mayBeLiving(Person $person, int $currentYear): bool
	{
		if (self::hasDied($person)) {
			return false;
		}

		$born = $this->birthYear($person);

		return $born === null || $born > $currentYear - self::Years;
	}

	/** The year of birth, or the latest the person can have been born judging by their descendants. */
	private function birthYear(Person $person): ?int
	{
		// The path leads from the person down to the root of the tree, one generation per step.
		$path = $person->path !== [] ? $person->path : [$person->slug];
		foreach ($path as $generations => $slug) {
			$descendant = $slug === $person->slug ? $person : $this->repository->person($slug);
			$born = $descendant?->birthYear();
			if ($born !== null) {
				return $born - $generations * self::GenerationYears;
			}
		}

		return null;
	}

	/** A death in the lifespan ("1850 – 1910", "† 1910"; not a range of birth years "1850/1851") or among the facts ("† 3. 5. 1910 Praha"). */
	private static function hasDied(Person $person): bool
	{
		$span = preg_split('/–|\s-\s/u', $person->y, 2);
		if (str_contains($person->y, '†') || ($span !== false && isset($span[1]) && Year::first($span[1]) !== null)) {
			return true;
		}

		foreach ($person->facts as $fact) {
			if (str_starts_with(ltrim($fact), '†')) {
				return true;
			}
		}

		return false;
	}
}
