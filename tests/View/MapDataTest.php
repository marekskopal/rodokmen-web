<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\SiteDataLoader;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\Image\Thumbnails;
use Rodokmen\Site\Image\WebpResizer;
use Rodokmen\Site\Tests\Support\Fixture;
use Rodokmen\Site\View\MapData;
use Rodokmen\Site\View\MapMigrations;
use Rodokmen\Site\View\View;

/** @phpstan-import-type MapPlace from MapData */
final class MapDataTest extends TestCase
{
	private string $dir = '';

	protected function tearDown(): void
	{
		Fixture::removeDir($this->dir);
	}

	public function testEventYearsComeFromTheFactsThatNameThePlace(): void
	{
		$places = $this->byName($this->mapData()[0]->places());

		// Jan: born and married in Praha; Josef: only his death; Antonín without facts: the year of birth.
		self::assertSame(
			['Jan Novák' => [1990, 2015], 'Josef Novák' => [2020], 'Antonín Novák' => [2024]],
			$this->peopleYears($places['Praha']),
		);
		self::assertSame([1990, 2015, 2020, 2024], $places['Praha']['ev']);
		self::assertSame(['Josef Novák' => [1960], 'Marie Malá' => []], $this->peopleYears($places['Brno']), 'no year at all');
		self::assertSame([1960], $places['Brno']['ev']);
	}

	public function testPlaceNameIsMatchedAsAWholeWord(): void
	{
		$places = $this->byName($this->mapData()[0]->places());

		// "Prah" is not "Praha": Jan counts with his year of birth only.
		self::assertSame(['Jan Novák' => [1990]], $this->peopleYears($places['Prah']));
	}

	public function testMigrationLeadsFromTheParentsBirthplaceToTheChild(): void
	{
		[, $repository, $migrations] = $this->mapData();

		// Antonín was born in Praha like his father, but his mother comes from Brno; Jan's father too. One move per
		// pair of places and colour of the child's line.
		self::assertSame(
			[
				['from' => 'Brno', 'to' => 'Praha', 'color' => $repository->lineColor(null), 'year' => 2024, 'people' => ['Antonín Novák']],
				['from' => 'Brno', 'to' => 'Praha', 'color' => $repository->lineColor(8), 'year' => 1990, 'people' => ['Jan Novák']],
			],
			$migrations->all(),
		);
	}

	public function testNoMigrationWithinOnePlace(): void
	{
		// Antonín born in Brno like his mother: only from his father's Praha.
		[, $repository, $migrations] = $this->mapData($this->siteData(antoninInBrno: true));

		self::assertSame(
			[
				['from' => 'Praha', 'to' => 'Brno', 'color' => $repository->lineColor(null), 'year' => 2024, 'people' => ['Antonín Novák']],
				['from' => 'Brno', 'to' => 'Praha', 'color' => $repository->lineColor(8), 'year' => 1990, 'people' => ['Jan Novák']],
			],
			$migrations->all(),
		);
	}

	public function testRangeStartsOnACenturyAndEndsOnADecade(): void
	{
		$mapData = $this->mapData()[0];

		self::assertSame([1900, 2020], $mapData->range($mapData->places()));
		self::assertNull($mapData->range([]));
	}

	/** @return array<string, mixed> Fixture data with Josef born in Brno, Marie there without any year, and "Prah" */
	private function siteData(bool $antoninInBrno = false): array
	{
		$data = Fixture::siteData();
		self::assertIsArray($data['people']);
		$people = $data['people'];
		self::assertIsArray($people['josef-novak-1960']);
		self::assertIsArray($people['marie-mala-1992']);
		$people['josef-novak-1960']['facts'] = ['* 3. 2. 1960 Brno', '† 2020 Praha'];
		$people['marie-mala-1992']['y'] = '';
		$brno = ['josef-novak-1960', 'marie-mala-1992'];
		if ($antoninInBrno) {
			self::assertIsArray($people['antonin-novak-2024']);
			$people['antonin-novak-2024']['facts'] = ['* 2024 Brno'];
			$brno[] = 'antonin-novak-2024';
		}

		$data['people'] = $people;
		self::assertIsArray($data['places']);
		$data['places'][] = [
			'name' => 'Brno',
			'lat' => 49.2,
			'lon' => 16.6,
			'lines' => [['k' => 8, 'people' => $brno]],
			'years' => [1960],
			'hypothesis' => false,
		];
		$data['places'][] = [
			'name' => 'Prah',
			'lat' => 49.9,
			'lon' => 14.5,
			'lines' => [['k' => 8, 'people' => ['jan-novak-1990']]],
			'years' => [],
			'hypothesis' => true,
		];

		return $data;
	}

	/**
	 * @param array<string, mixed>|null $data
	 * @return array{MapData, Repository, MapMigrations}
	 */
	private function mapData(?array $data = null): array
	{
		$this->dir = Fixture::dataDir($data ?? $this->siteData());
		$config = Fixture::config($this->dir);
		$repository = new Repository($config, new SiteDataLoader($config));
		$view = new View($config, $repository, new Stories($repository), new Thumbnails($config, new WebpResizer()));

		return [new MapData($repository, $view), $repository, new MapMigrations($repository, $view->timeline)];
	}

	/**
	 * @param list<MapPlace> $places
	 * @return array<string, MapPlace>
	 */
	private function byName(array $places): array
	{
		return array_column($places, null, 'name');
	}

	/**
	 * @param MapPlace $place
	 * @return array<string, list<int>>
	 */
	private function peopleYears(array $place): array
	{
		$years = [];
		foreach ($place['groups'] as $group) {
			foreach ($group['people'] as $person) {
				$years[$person['name']] = $person['ev'];
			}
		}

		return $years;
	}
}
