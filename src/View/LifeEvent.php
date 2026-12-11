<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Model\Record;

/** A birth, baptism, marriage or death of an ancestor with an exact date (at least the year). */
final readonly class LifeEvent
{
	public function __construct(
		public LifeEventKind $kind,
		public Person $person,
		/** The other spouse of a marriage, when known (and visible). */
		public ?Person $partner,
		public int $year,
		/** Null when only the year of the event is known. */
		public ?int $month,
		/** Null when only the month or the year is known. */
		public ?int $day,
		/** The register entry documenting the event. */
		public ?Record $record,
	) {
	}

	/** Whether the event dates $other more precisely: the same year, with the month or the day it lacks. */
	public function refines(self $other): bool
	{
		return $this->year === $other->year && $this->precision() > $other->precision();
	}

	/** The other spouse of a marriage with $person, when the event has one. */
	public function partnerOf(Person $person): ?Person
	{
		if ($this->partner === null) {
			return null;
		}

		return $this->person->slug === $person->slug ? $this->partner : $this->person;
	}

	/** The date as the site writes it: "14. 2. 1776", "2/1776" or "1776". */
	public function date(): string
	{
		if ($this->month === null) {
			return (string) $this->year;
		}

		return $this->day !== null ? $this->day . '. ' . $this->month . '. ' . $this->year : $this->month . '/' . $this->year;
	}

	/** "se narodil", "se vzali" …: the verb after "před N lety". */
	public function verb(): string
	{
		return $this->kind->verb($this->person, $this->partner !== null);
	}

	private function precision(): int
	{
		return ($this->month !== null ? 1 : 0) + ($this->day !== null ? 1 : 0);
	}
}
