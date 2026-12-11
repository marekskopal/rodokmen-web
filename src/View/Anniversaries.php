<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

use DateTimeImmutable;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Share\ShareScope;

/**
 * Round anniversaries (50, 100, 150 … years) of the ancestors' births, baptisms, marriages and deaths (LifeEvents) for
 * the home page.
 */
final readonly class Anniversaries
{
	public const Step = 50;

	/** How many months ahead to look when the current one has no anniversary. */
	private const MonthsAhead = 12;

	public function __construct(private LifeEvents $lifeEvents)
	{
	}

	/**
	 * Anniversaries in the month of $today, or in the nearest later month that has some; null when there is none.
	 * A guest ($scope) sees only the persons of the link and not those who may be living, and no register entries.
	 */
	public function month(DateTimeImmutable $today, ?ShareScope $scope = null): ?AnniversaryMonth
	{
		$events = $scope === null ? $this->lifeEvents->all() : $this->visible($scope);
		$year = (int) $today->format('Y');
		$month = (int) $today->format('n');
		for ($ahead = 0; $ahead < self::MonthsAhead; $ahead++) {
			$m = ($month - 1 + $ahead) % 12 + 1;
			$y = $year + intdiv($month - 1 + $ahead, 12);
			$anniversaries = self::round($events, $y, $m);
			if ($anniversaries !== []) {
				return new AnniversaryMonth($y, $m, $ahead === 0, $anniversaries, self::round($events, $y, null));
			}
		}

		$yearOnly = self::round($events, $year, null);

		return $yearOnly !== [] ? new AnniversaryMonth($year, $month, true, [], $yearOnly) : null;
	}

	/**
	 * The anniversaries in the month (null = of the events known only by the year) of $year, by day and the oldest
	 * first; events known only by the month come after those with a day.
	 *
	 * @param list<LifeEvent> $events
	 * @return list<Anniversary>
	 */
	private static function round(array $events, int $year, ?int $month): array
	{
		$anniversaries = [];
		foreach ($events as $event) {
			$years = $year - $event->year;
			if ($event->month === $month && $years >= self::Step && $years % self::Step === 0) {
				$anniversaries[] = new Anniversary($event, $years);
			}
		}

		usort(
			$anniversaries,
			static fn (Anniversary $a, Anniversary $b): int => [$a->event->day ?? 32, $a->event->year] <=> [$b->event->day ?? 32, $b->event->year],
		);

		return $anniversaries;
	}

	/**
	 * The events a guest may see: of persons in the link who are not possibly living; a partner outside the link is
	 * left out, and so are the register entries.
	 *
	 * @return list<LifeEvent>
	 */
	private function visible(ShareScope $scope): array
	{
		$visible = static fn (?Person $p): bool => $p !== null && $scope->allowsPerson($p->slug) && !$scope->hidesDetailsOf($p);
		$events = [];
		foreach ($this->lifeEvents->all() as $event) {
			if ($visible($event->person)) {
				$partner = $visible($event->partner) ? $event->partner : null;
				$events[] = new LifeEvent($event->kind, $event->person, $partner, $event->year, $event->month, $event->day, null);
			} elseif ($visible($event->partner) && $event->partner !== null) {
				$events[] = new LifeEvent($event->kind, $event->partner, null, $event->year, $event->month, $event->day, null);
			}
		}

		return $events;
	}
}
