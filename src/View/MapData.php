<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Model\Place;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\Year;

/**
 * Places of the map page with the years of the events of their people, for the time slider (the moves of the family
 * are in MapMigrations).
 *
 * The export has no year per place and person, so the years come from the facts of the person that name the place
 * ("* 23. 4. 1746 Lomnice", "† 1801 Lomnice"); a person without such a fact counts with the year of birth.
 *
 * @phpstan-type MapPerson array{name: string, y: string, url: string, ev: list<int>}
 * @phpstan-type MapGroup array{color: string, line: string, people: list<MapPerson>}
 * @phpstan-type MapPlace array{name: string, lat: float, lon: float, years: list<int>, hypothesis: bool, ev: list<int>, groups: list<MapGroup>}
 */
final readonly class MapData
{
	public function __construct(private Repository $repository, private View $view)
	{
	}

	/** @return list<MapPlace> */
	public function places(): array
	{
		$places = [];
		foreach ($this->repository->places() as $place) {
			$groups = [];
			$placeYears = [];
			foreach ($place->lines as $group) {
				$k = $group->k !== 0 ? $group->k : null;
				$people = [];
				foreach ($group->people as $slug) {
					$person = $this->repository->person($slug);
					if ($person === null) {
						continue;
					}

					$years = $this->eventYears($person, $place);
					$placeYears = [...$placeYears, ...$years];
					$people[] = ['name' => $person->name, 'y' => $person->y, 'url' => $this->view->personUrl($slug), 'ev' => $years];
				}

				$groups[] = [
					'color' => $this->repository->lineColor($k),
					'line' => $this->repository->lineByNumber($k)->name ?? 'Nejbližší rodina',
					'people' => $people,
				];
			}

			$places[] = [
				'name' => $place->name,
				'lat' => $place->lat,
				'lon' => $place->lon,
				'years' => $place->years,
				'hypothesis' => $place->hypothesis,
				'ev' => self::sortedUnique($placeYears),
				'groups' => $groups,
			];
		}

		return $places;
	}

	/**
	 * The first and the last window start of the time slider: the earliest year rounded down to a century (so that
	 * both the century and the decade steps of the slider stay on round years) and the latest rounded down to a decade.
	 *
	 * @param list<MapPlace> $places
	 * @return array{int, int}|null null when no place has a year
	 */
	public function range(array $places): ?array
	{
		$years = array_merge(...array_map(static fn (array $place): array => $place['ev'], $places));
		if ($years === []) {
			return null;
		}

		return [intdiv(min($years), 100) * 100, intdiv(max($years), 10) * 10];
	}

	/**
	 * Years of the facts of the person that name the place; without any, the year of birth.
	 *
	 * @return list<int>
	 */
	private function eventYears(Person $person, Place $place): array
	{
		$years = [];
		$places = $this->repository->placesOf($person->slug);
		foreach ($person->facts as $fact) {
			$year = Year::first($fact);
			if ($year !== null && $place->isNamedIn($fact, $places)) {
				$years[] = $year;
			}
		}

		if ($years === []) {
			$year = $person->birthYear() ?? Year::first($person->y);

			return $year !== null ? [$year] : [];
		}

		return self::sortedUnique($years);
	}

	/**
	 * @param list<int> $years
	 * @return list<int>
	 */
	private static function sortedUnique(array $years): array
	{
		$years = array_values(array_unique($years));
		sort($years);

		return $years;
	}
}
