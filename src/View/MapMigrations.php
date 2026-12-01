<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Model\Place;
use Rodokmen\Site\Data\Repository;

/**
 * Moves of the family for the map: from the place where a parent was born to the place where the child was born.
 *
 * @phpstan-type MapMigration array{from: string, to: string, color: string, year: ?int, people: list<string>}
 */
final readonly class MapMigrations
{
	public function __construct(private Repository $repository, private Timeline $timeline)
	{
	}

	/**
	 * One move per pair of places and colour of the child's line, with the earliest year of birth of its children.
	 *
	 * @return list<MapMigration>
	 */
	public function all(): array
	{
		$edges = [];
		foreach ($this->repository->people() as $child) {
			$to = $this->homePlace($child);
			if ($to === null) {
				continue;
			}

			// Both parents from one place make one move of the child.
			$froms = [];
			foreach ([$child->father, $child->mother] as $parentSlug) {
				$from = $parentSlug !== null ? $this->homePlace($this->repository->person($parentSlug)) : null;
				if ($from !== null && $from->name !== $to->name) {
					$froms[$from->name] = $from;
				}
			}

			foreach ($froms as $from) {
				$edges = $this->withMove($edges, $from, $to, $child);
			}
		}

		return array_values($edges);
	}

	/**
	 * @param array<string, MapMigration> $edges
	 * @return array<string, MapMigration>
	 */
	private function withMove(array $edges, Place $from, Place $to, Person $child): array
	{
		$color = $this->repository->lineColor($child->line);
		$key = $from->name . "\0" . $to->name . "\0" . $color;
		$edge = $edges[$key] ?? ['from' => $from->name, 'to' => $to->name, 'color' => $color, 'year' => null, 'people' => []];
		// Only the year of birth: a lifespan with only the death ("? – 1801") dates no move.
		$year = $child->birthYear();
		if ($year !== null && ($edge['year'] === null || $year < $edge['year'])) {
			$edge['year'] = $year;
		}

		// Every child once, two children of the same name too.
		$edge['people'][] = $child->name;
		$edges[$key] = $edge;

		return $edges;
	}

	/** The place where the person was born: the one named in a birth fact, or else the first place of the person. */
	private function homePlace(?Person $person): ?Place
	{
		if ($person === null) {
			return null;
		}

		$places = $this->repository->placesOf($person->slug);
		foreach ($person->facts as $fact) {
			if ($this->timeline->fact($fact)['type'] !== 'birth') {
				continue;
			}

			foreach ($places as $place) {
				if ($place->isNamedIn($fact, $places)) {
					return $place;
				}
			}
		}

		return $places[0] ?? null;
	}
}
