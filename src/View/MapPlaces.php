<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

use Rodokmen\Site\Data\Repository;

/** Places for the map on the home page, each with the colours of its lines. */
final readonly class MapPlaces
{
	public function __construct(private Repository $repository)
	{
	}

	/** @return list<array{name: string, lat: float, lon: float, colors: list<string>}> */
	public function all(): array
	{
		$places = [];
		foreach ($this->repository->places() as $place) {
			$colors = [];
			foreach ($place->lines as $group) {
				$colors[] = $this->repository->lineColor($group->k !== 0 ? $group->k : null);
			}
			$places[] = [
				'name' => $place->name,
				'lat' => $place->lat,
				'lon' => $place->lon,
				// A place without any line still gets a visible marker.
				'colors' => $colors !== [] ? array_values(array_unique($colors)) : [$this->repository->lineColor(null)],
			];
		}

		return $places;
	}
}
