<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Statistics;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\SiteDataLoader;
use Rodokmen\Site\Tests\Support\Fixture;
use Rodokmen\Site\View\Statistics\Count;
use Rodokmen\Site\View\Statistics\Distribution;
use Rodokmen\Site\View\Statistics\GenerationCompleteness;
use Rodokmen\Site\View\Statistics\MostCommon;
use Rodokmen\Site\View\Statistics\NameCentury;
use Rodokmen\Site\View\Statistics\SexDistributions;
use Rodokmen\Site\View\Statistics\Statistics;
use Rodokmen\Site\View\Timeline;

final class StatisticsTest extends TestCase
{
	private string $dir = '';

	protected function tearDown(): void
	{
		Fixture::removeDir($this->dir);
	}

	public function testDistribution(): void
	{
		self::assertNull(Distribution::of('x', []));
		self::assertEquals(new Distribution('x', 1, 60.0, 60.0, 60.0, 60.0, 60.0), Distribution::of('x', [60]));
		self::assertEquals(new Distribution('x', 4, 10.0, 17.5, 25.0, 32.5, 40.0), Distribution::of('x', [40, 10, 30, 20]));
		self::assertEquals(new Distribution('x', 5, 1.0, 2.0, 3.0, 4.0, 5.0), Distribution::of('x', [5, 4, 3, 2, 1]));
	}

	public function testCenturies(): void
	{
		self::assertSame([1700, 1800, 1900], [Statistics::century(1746), Statistics::century(1800), Statistics::century(1999)]);
		self::assertSame('1700–1799', Statistics::centuryLabel(1700));
	}

	public function testLifespansOnTheFixture(): void
	{
		// Only Josef (1960 – 2020) has both years; the others are living.
		self::assertEquals([new Distribution('1900–1999', 1, 60.0, 60.0, 60.0, 60.0, 60.0)], $this->statistics()->lifespans());
	}

	public function testLifespansByCenturyWithoutMistakes(): void
	{
		$statistics = $this->statistics($this->withPeople([
			['1746 – 1801', 'M', []],
			['1750 – 1820', 'F', []],
			['1801 – 1850', 'M', []],
			['1700 – 1600', 'M', []],
			['1600 – 1800', 'M', []],
			['† 1790', 'M', []],
			['1720 – před 1790', 'M', []],
			['po 1700 – 1790', 'M', []],
		]));

		self::assertSame(
			[['1700–1799', 2, 55.0, 70.0], ['1800–1899', 1, 49.0, 49.0], ['1900–1999', 1, 60.0, 60.0]],
			array_map(static fn (Distribution $d): array => [$d->label, $d->n, $d->min, $d->max], $statistics->lifespans()),
		);
	}

	public function testMarriageAgesOfMenAndWomen(): void
	{
		$statistics = $this->statistics($this->withPeople([
			['1850 – 1900', 'M', ['* 1850 Holice', '× 20. 6. 1878 Holice čp. 1850, Anna', '× 1890 Holice, Marie']],
			['1855 – 1910', 'F', ['× 20. 6. 1878 Holice, Jan']],
			['1860 – 1920', 'F', ['⚭ 1870 Holice']],
			['1700 – 1760', 'M', ['× 1801 Holice']],
			['1840 – 1900', 'F', ['× Holice, Josef Novák (* 1860)']],
		]));

		$rows = $statistics->marriageAges();

		self::assertSame(['1800–1899', '1900–1999'], array_map(static fn (SexDistributions $r): string => $r->label, $rows));
		// The first of two marriages, never a house number; a bride of ten is a mistake.
		self::assertSame(28.0, $rows[0]->men?->median);
		self::assertSame(23.0, $rows[0]->women?->median);
		self::assertSame(1, $rows[0]->women->n);
		// Jan Novák of the fixture: born 1990, married 2015.
		self::assertSame(25.0, $rows[1]->men?->median);
		self::assertNull($rows[1]->women);
	}

	public function testChildrenCountTheAncestorAndTheFullSiblings(): void
	{
		self::assertEquals([new Count('1', 1), new Count('2', 1)], $this->statistics()->childrenCounts());
	}

	public function testNamesBySexAndCentury(): void
	{
		$mostCommon = $this->mostCommon($this->withPeople([
			['1900 – 1950', 'M', [], 'Jan Nepomuk Dvořák'],
			['1901 – 1950', 'M', [], 'Josef Malý'],
			['1902 – 1950', 'M', [], 'Josef Pokorný'],
			['1903 – 1950', 'M', [], 'N. N.'],
			['1904 – 1950', 'F', [], 'Anna'],
			['1905 – 1950', 'F', [], 'Neznámá', 'unk'],
		]));

		self::assertEquals(
			[
				new NameCentury('1900–1999', [new Count('Josef', 3), new Count('Jan', 2)], [new Count('Anna', 1), new Count('Marie', 1)]),
				new NameCentury('2000–2099', [new Count('Antonín', 1)], []),
			],
			$mostCommon->names(),
		);
	}

	public function testTradesAreCountedOncePerAncestor(): void
	{
		$mostCommon = $this->mostCommon($this->withPeople([
			['1850 – 1900', 'M', ['kovář v Holicích', 'Kovář', 'rolník']],
			['1851 – 1900', 'M', ['kovář']],
			['1852 – 1900', 'F', ['provd. Nováková', 'švadlena, později hospodyně']],
		]));

		self::assertEquals(
			[new Count('kovář', 2), new Count('rolník', 1), new Count('švadlena', 1)],
			$mostCommon->trades(),
		);
	}

	public function testCompletenessByGeneration(): void
	{
		$data = $this->withPeople([['1930 – 2000', 'M', [], 'Neznámý', 'unk', 2], ['1700 – 1760', 'F', [], 'Anna Stará', 'mh', 4]]);
		$rows = $this->statistics($data)->completeness();

		self::assertSame([1, 2, 3, 4], array_map(static fn (GenerationCompleteness $g): int => $g->gen, $rows));
		self::assertSame([2, 4, 8, 16], array_map(static fn (GenerationCompleteness $g): int => $g->slots, $rows));
		self::assertSame(['doc' => 2, 'prob' => 0, 'fam' => 0, 'mh' => 0, 'unk' => 0], $rows[0]->byEvidence);
		self::assertSame([2, 0, 1.0], [$rows[0]->known(), $rows[0]->missing(), $rows[0]->share()]);
		// Josef and an ancestor of unknown identity, who holds a slot but is not known.
		self::assertSame([1, 2, .25], [$rows[1]->known(), $rows[1]->missing(), $rows[1]->share()]);
		self::assertSame([0, 8], [$rows[2]->known(), $rows[2]->missing()], 'a generation without anybody');
		self::assertSame(1, $rows[3]->byEvidence['mh']);
	}

	public function testNothingWithoutPeople(): void
	{
		$data = Fixture::siteData();
		$data['people'] = [];
		$data['families'] = [];
		$repository = $this->repository($data);
		$statistics = new Statistics($repository, new Timeline());

		self::assertSame([[], [], [], [], [], []], [
			$statistics->lifespans(),
			$statistics->marriageAges(),
			$statistics->childrenCounts(),
			new MostCommon($repository)->names(),
			new MostCommon($repository)->trades(),
			$statistics->completeness(),
		]);
	}

	/**
	 * The fixture with more ancestors, each [lifespan, sex, facts, name = "Jan Novák", st = "doc", generation = 3].
	 *
	 * @param list<array{0: string, 1: string, 2: list<string>, 3?: string, 4?: string, 5?: int}> $people
	 * @return array<string, mixed>
	 */
	private function withPeople(array $people): array
	{
		$data = Fixture::siteData();
		self::assertIsArray($data['people']);
		foreach ($people as $i => $person) {
			$slug = 'predek-' . $i;
			$data['people'][$slug] = [
				'k' => 100 + $i,
				'slug' => $slug,
				'name' => $person[3] ?? 'Jan Novák',
				'y' => $person[0],
				'st' => $person[4] ?? 'doc',
				'gen' => $person[5] ?? 3,
				'sex' => $person[1],
				'facts' => $person[2],
			];
		}

		return $data;
	}

	/** @param array<string, mixed>|null $data */
	private function mostCommon(?array $data = null): MostCommon
	{
		return new MostCommon($this->repository($data));
	}

	/** @param array<string, mixed>|null $data */
	private function statistics(?array $data = null): Statistics
	{
		return new Statistics($this->repository($data), new Timeline());
	}

	/** @param array<string, mixed>|null $data */
	private function repository(?array $data): Repository
	{
		$this->dir = Fixture::dataDir($data);
		$config = Fixture::config($this->dir);

		return new Repository($config, new SiteDataLoader($config));
	}
}
