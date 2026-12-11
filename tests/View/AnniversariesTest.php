<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\SiteDataLoader;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\Share\Share;
use Rodokmen\Site\Share\ShareScope;
use Rodokmen\Site\Tests\Support\Fixture;
use Rodokmen\Site\View\Anniversaries;
use Rodokmen\Site\View\Anniversary;
use Rodokmen\Site\View\AnniversaryMonth;
use Rodokmen\Site\View\LifeEventKind;
use Rodokmen\Site\View\LifeEvents;
use RuntimeException;

/**
 * Fixture: Antonín (2024) – parents Jan (* 1. 5. 1990 Praha, × 2015 Praha, Marie Malá; baptism entry of 1. 5. 1990)
 * and Marie (1992 – ?) – Jan's father Josef (1960 – 2020, no facts). Jan turns 50 in May 2040.
 */
final class AnniversariesTest extends TestCase
{
	/** @var list<string> */
	private array $dirs = [];

	protected function tearDown(): void
	{
		foreach ($this->dirs as $dir) {
			Fixture::removeDir($dir);
		}
	}

	public function testRoundAnniversaryInTheCurrentMonthWithItsRegisterEntry(): void
	{
		$month = $this->month('2040-05-20');

		self::assertSame(
			[2040, 5, true, '1. 5. 1990 Jan Novák se narodil před 50 lety'],
			[$month->year, $month->month, $month->current, ...self::lines($month)],
		);
		self::assertSame('květen 2040', $month->name());
		self::assertSame('praha_krest_jan_novak_1990', $month->anniversaries[0]->event->record?->key);
		self::assertSame([], $month->yearOnly);
	}

	public function testWithoutAnniversaryThisMonthTheNearestLaterOne(): void
	{
		$month = $this->month('2039-12-03');

		self::assertSame([2040, 5, false], [$month->year, $month->month, $month->current]);
		self::assertNull($this->anniversaries()->month(new DateTimeImmutable('2040-06-01')));
		self::assertNull($this->anniversaries()->month(new DateTimeImmutable('2055-04-01')), 'not round: 65 and 40 years');
	}

	public function testOrderedByDayAndOldestFirstEventsWithoutDayLast(): void
	{
		$month = $this->month('2026-12-01', [
			'josef-novak-1960' => ['* 24. 12. 1776 Praha', '† 12/1876 Praha'],
			'marie-mala-1992' => ['* 24. 12. 1926 Brno', '† 3. 12. 1976 Brno'],
		]);

		self::assertSame([
			'3. 12. 1976 Marie Malá zemřela před 50 lety',
			'24. 12. 1776 Josef Novák se narodil před 250 lety',
			'24. 12. 1926 Marie Malá se narodila před 100 lety',
			'12/1876 Josef Novák zemřel před 150 lety',
		], self::lines($month));
	}

	public function testMarriageOnceForTheCoupleKnownOnlyByTheYear(): void
	{
		$data = Fixture::siteData();
		$data = self::with($data, 'families', 'jan-novak-1990-a-marie-mala-1992', 'marriage', ['× 2015 Praha']);
		$data = self::with($data, 'people', 'marie-mala-1992', 'facts', ['× 2015 Praha, Jan Novák']);
		$data = self::with($data, 'people', 'marie-mala-1992', 'spouse', 'jan-novak-1990');
		$month = $this->anniversaries($data)->month(new DateTimeImmutable('2065-04-01'));

		self::assertNotNull($month);
		self::assertSame([[], [2065, 4, true]], [$month->anniversaries, [$month->year, $month->month, $month->current]]);
		self::assertSame(['2015 Jan Novák a Marie Malá se vzali před 50 lety'], self::lines($month, yearOnly: true));
	}

	public function testMarriageWithSomeoneElseIsThePersonsOwn(): void
	{
		$month = $this->month('2065-01-01', ['jan-novak-1990' => ['× 2015 Praha, Eva Černá']]);

		self::assertSame(['2015 Jan Novák se oženil před 50 lety'], self::lines($month, yearOnly: true));
	}

	public function testSpouseNamedWithoutTheBirthSurname(): void
	{
		$data = self::facts(['jan-novak-1990' => ['× 2015 Praha, Marie Nováková']]);
		$data = self::with($data, 'people', 'marie-mala-1992', 'name', 'Marie Nováková roz. Malá');
		$month = $this->anniversaries($data)->month(new DateTimeImmutable('2065-01-01'));

		self::assertSame(['2015 Jan Novák a Marie Nováková roz. Malá se vzali před 50 lety'], self::lines($month, yearOnly: true));
	}

	public function testMorePreciseMarriageOfOneSpouseKeepsTheOther(): void
	{
		$month = $this->month('2065-04-01', ['marie-mala-1992' => ['× 3. 4. 2015 Praha']]);

		self::assertSame(['3. 4. 2015 Marie Malá a Jan Novák se vzali před 50 lety'], self::lines($month));
		self::assertSame([], $month->yearOnly);
	}

	public function testMarriageEntryOfTheChildIsNotTheParents(): void
	{
		$data = Fixture::siteData();
		$records = $data['records'] ?? null;
		if (!is_array($records) || !is_array($records[0] ?? null)) {
			throw new RuntimeException('The fixture has no register entry');
		}

		$wedding = $records[0];
		$wedding['key'] = 'praha_oddani_antonin_novak_2050';
		$wedding['kind'] = 'O';
		$wedding['date'] = '3. 6. 2050';
		$wedding['people'] = ['antonin-novak-2024', 'jan-novak-1990', 'marie-mala-1992'];
		$records[] = $wedding;
		$data['records'] = $records;

		self::assertNull($this->anniversaries($data)->month(new DateTimeImmutable('2100-06-01')));
	}

	public function testRegisterEntryGivesTheBaptismWithoutABirthFact(): void
	{
		$month = $this->month('2040-05-01', ['jan-novak-1990' => []]);

		self::assertSame(LifeEventKind::Baptism, $month->anniversaries[0]->event->kind);
		self::assertSame(['1. 5. 1990 Jan Novák byl pokřtěn před 50 lety'], self::lines($month));
	}

	public function testRegisterEntryWithTheDayRefinesAFactWithOnlyTheYear(): void
	{
		$month = $this->month('2040-05-01', ['jan-novak-1990' => ['* 1990 Praha']]);

		self::assertSame(['1. 5. 1990 Jan Novák byl pokřtěn před 50 lety'], self::lines($month));
		self::assertSame([], $month->yearOnly);
	}

	public function testDeathEntryDatesOnlyTheOnePersonWhoDiedInItsYear(): void
	{
		$entry = static function (array $people, string $marie): array {
			$data = Fixture::siteData();
			$records = $data['records'];
			self::assertIsArray($records);
			$records[] = ['key' => 'praha_umrti_1', 'kind' => 'Z', 'date' => '12. 3. 2020', 'title' => 'Úmrtí', 'people' => $people];
			$data['records'] = $records;

			return self::with($data, 'people', 'marie-mala-1992', 'y', $marie);
		};
		$today = new DateTimeImmutable('2070-03-01');

		$month = $this->anniversaries($entry(['josef-novak-1960', 'marie-mala-1992'], '1992 – ?'))->month($today);
		self::assertSame(['12. 3. 2020 Josef Novák zemřel před 50 lety'], self::lines($month));
		self::assertSame('praha_umrti_1', $month?->anniversaries[0]->event->record?->key);
		self::assertNull(
			$this->anniversaries($entry(['josef-novak-1960', 'marie-mala-1992'], '1992 – 2020'))->month($today),
			'both died in 2020: whose death the entry is, is not known',
		);
	}

	public function testBirthBeforeBaptismAndNoAnniversaryOfApproximateDates(): void
	{
		self::assertSame(
			['1. 5. 1990 Jan Novák se narodil před 50 lety'],
			self::lines($this->month('2040-05-01', ['jan-novak-1990' => ['pokřtěn 2. 5. 1990', '* 1. 5. 1990 Praha']])),
		);
		self::assertNull($this->anniversaries(self::facts(['marie-mala-1992' => ['* asi 1941 Brno', '† před 1991 Brno']]))
			->month(new DateTimeImmutable('2041-01-01')));
	}

	public function testGuestSeesOnlyThePersonsOfTheLinkWhoAreNotLiving(): void
	{
		$data = self::facts(['marie-mala-1992' => ['× 1. 5. 1990 Praha, Jan Novák']]);
		$data = self::with($data, 'people', 'marie-mala-1992', 'spouse', 'jan-novak-1990');
		$repository = $this->repository($data);
		$anniversaries = new Anniversaries(new LifeEvents($repository));
		$today = new DateTimeImmutable('2040-05-01');
		$scope = static fn (string $root, bool $hideLiving): ShareScope => new ShareScope(
			new Share('0123456789abcdef', '', 1, null, ancestorsRoot: $root, hideLiving: $hideLiving),
			$repository,
			new Stories($repository),
			2040,
		);

		$jan = $anniversaries->month($today, $scope('jan-novak-1990', false));
		self::assertNotNull($jan);
		self::assertSame(
			['1. 5. 1990 Jan Novák se narodil před 50 lety', '1. 5. 1990 Jan Novák se oženil před 50 lety'],
			self::lines($jan),
		);
		self::assertNull($jan->anniversaries[0]->event->record, 'guests cannot open register entries');
		self::assertSame(
			['1. 5. 1990 Marie Malá se vdala před 50 lety'],
			self::lines($anniversaries->month($today, $scope('marie-mala-1992', false))),
		);
		self::assertNull($anniversaries->month($today, $scope('jan-novak-1990', true)), 'Jan born 1990 may be living');
	}

	/** @param array<string, list<string>> $facts facts by person slug instead of the fixture's */
	private function month(string $today, array $facts = []): AnniversaryMonth
	{
		$month = $this->anniversaries($facts === [] ? null : self::facts($facts))->month(new DateTimeImmutable($today));
		self::assertNotNull($month);

		return $month;
	}

	/** @param array<string, mixed>|null $data */
	private function anniversaries(?array $data = null): Anniversaries
	{
		return new Anniversaries(new LifeEvents($this->repository($data)));
	}

	/** @param array<string, mixed>|null $data */
	private function repository(?array $data): Repository
	{
		$dir = Fixture::dataDir($data);
		$this->dirs[] = $dir;
		$config = Fixture::config($dir);

		return new Repository($config, new SiteDataLoader($config));
	}

	/**
	 * @param array<string, list<string>> $facts
	 * @return array<string, mixed>
	 */
	private static function facts(array $facts): array
	{
		$data = Fixture::siteData();
		foreach ($facts as $slug => $personFacts) {
			$data = self::with($data, 'people', $slug, 'facts', $personFacts);
		}

		return $data;
	}

	/**
	 * $data with $data[$list][$key][$field] = $value.
	 *
	 * @param array<string, mixed> $data
	 * @return array<string, mixed>
	 */
	private static function with(array $data, string $list, string $key, string $field, mixed $value): array
	{
		$items = $data[$list] ?? null;
		if (!is_array($items) || !is_array($items[$key] ?? null)) {
			throw new RuntimeException('The fixture has no ' . $key);
		}

		$items[$key][$field] = $value;
		$data[$list] = $items;

		return $data;
	}

	/** @return list<string> "date person verb before N years" of each anniversary */
	private static function lines(?AnniversaryMonth $month, bool $yearOnly = false): array
	{
		self::assertNotNull($month);

		return array_map(
			static fn (Anniversary $a): string => $a->event->date() . ' ' . $a->event->person->name
				. ($a->event->partner !== null ? ' a ' . $a->event->partner->name : '')
				. ' ' . $a->event->verb() . ' před ' . $a->years . ' lety',
			$yearOnly ? $month->yearOnly : $month->anniversaries,
		);
	}
}
