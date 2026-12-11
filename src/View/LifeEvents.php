<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

use Rodokmen\Site\Data\Model\Family;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Model\Record;
use Rodokmen\Site\Data\Model\RecordKind;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Export\FactParser;
use Rodokmen\Site\Export\GedcomDate;

/**
 * The ancestors' births, baptisms, marriages and deaths with an exact date (at least the year), for the anniversaries.
 * They come from the persons' facts and the families' marriage facts; a register entry (N, O, Z) adds the event its
 * person has no fact for. Approximate dates ("asi 1720", "před 1740") are left out.
 */
final class LifeEvents
{
	/** @var list<LifeEvent>|null */
	private ?array $events = null;

	public function __construct(private readonly Repository $repository)
	{
	}

	/**
	 * All life events with an exact date, at most one birth (or baptism) and one death of each person.
	 *
	 * @return list<LifeEvent>
	 */
	public function all(): array
	{
		if ($this->events !== null) {
			return $this->events;
		}

		$events = [];
		foreach ($this->repository->people() as $person) {
			$this->addFacts($events, $person);
		}

		foreach ($this->repository->families() as $family) {
			$this->addFamily($events, $family);
		}

		foreach ($this->repository->records() as $record) {
			$this->addRecord($events, $record);
		}

		// A marriage is kept under the keys of both spouses.
		$unique = [];
		foreach ($events as $event) {
			$unique[spl_object_id($event)] = $event;
		}
		$this->events = array_values($unique);

		return $this->events;
	}

	/** @param array<string, LifeEvent> $events by the key of add() */
	private function addFacts(array &$events, Person $person): void
	{
		$spouse = $this->repository->person($person->spouse);
		$parsed = [];
		foreach ($person->facts as $fact) {
			$event = FactParser::event($fact);
			$kind = $event !== null ? LifeEventKind::fromTag($event->tag) : null;
			if ($event === null || $kind === null) {
				continue;
			}

			// The spouse of the tree, when the fact names them; a marriage with someone else stays the person's own.
			$partner = $kind === LifeEventKind::Marriage && $spouse !== null && FactParser::names($fact, $spouse->name) ? $spouse : null;
			$parsed[] = [$kind, $partner, $event->date];
		}

		// The birth before the baptism: the person's birthday is the anniversary, not the day of the baptism.
		$order = array_flip(array_map(static fn (LifeEventKind $kind): string => $kind->value, LifeEventKind::cases()));
		usort($parsed, static fn (array $a, array $b): int => $order[$a[0]->value] <=> $order[$b[0]->value]);
		foreach ($parsed as [$kind, $partner, $date]) {
			$this->add($events, $kind, $person, $partner, $date, $person->records);
		}
	}

	/** @param array<string, LifeEvent> $events by the key of add() */
	private function addFamily(array &$events, Family $family): void
	{
		$father = $this->repository->person($family->father);
		$mother = $this->repository->person($family->mother);
		$spouse = $father ?? $mother;
		if ($spouse === null) {
			return;
		}

		foreach ($family->marriage as $fact) {
			$event = FactParser::event($fact);
			$this->add($events, LifeEventKind::Marriage, $spouse, $father !== null ? $mother : null, $event?->date, $family->records);
		}
	}

	/**
	 * The event of a register entry for its persons who have no fact for it: a baptism of the person born in its year,
	 * a death of the person who died in its year, a marriage of a couple of the tree – not of the parents of the groom or
	 * the bride, whose child the entry names too.
	 *
	 * @param array<string, LifeEvent> $events by the key of add()
	 */
	private function addRecord(array &$events, Record $record): void
	{
		$date = GedcomDate::fromCzech($record->date);
		$people = array_values(array_filter(array_map($this->repository->person(...), $record->people)));
		$kind = match ($record->kind) {
			RecordKind::Birth => LifeEventKind::Baptism,
			RecordKind::Death => LifeEventKind::Death,
			RecordKind::Marriage => LifeEventKind::Marriage,
			RecordKind::Index, RecordKind::Census, RecordKind::Other => null,
		};
		if ($kind === LifeEventKind::Marriage) {
			foreach ($people as $person) {
				if (
					$person->spouse !== null
					&& in_array($person->spouse, $record->people, true)
					&& !in_array($person->child, $record->people, true)
				) {
					$this->add($events, $kind, $person, $this->repository->person($person->spouse), $date, [$record->key]);
				}
			}

			return;
		}

		// The entry names its persons without their roles: its date is the event of the one born (died) in its year,
		// never of another person who happens to be born (die) in the same year.
		$year = $record->year();
		$matching = array_values(array_filter(
			$people,
			static fn (Person $p): bool => ($kind === LifeEventKind::Baptism ? $p->birthYear() : $p->deathYear()) === $year,
		));
		if ($kind !== null && count($matching) === 1) {
			$this->add($events, $kind, $matching[0], null, $date, [$record->key]);
		}
	}

	/**
	 * Adds the event unless its person already has one in its slot (LifeEventKind::slot()) that it does not refine.
	 *
	 * @param array<string, LifeEvent> $events
	 * @param list<string> $recordKeys where to look for the register entry of the event
	 */
	private function add(array &$events, LifeEventKind $kind, Person $person, ?Person $partner, ?string $date, array $recordKeys): void
	{
		$parts = GedcomDate::parts($date);
		if ($parts === null) {
			return;
		}

		[$year, $month, $day] = $parts;
		// A more precise marriage known only from one spouse keeps the other one of the event it refines.
		$partner ??= ($events[$kind->slot($person, $year)] ?? null)?->partnerOf($person);

		$keys = array_map(static fn (Person $p): string => $kind->slot($p, $year), $partner !== null ? [$person, $partner] : [$person]);
		$event = new LifeEvent($kind, $person, $partner, $year, $month, $day, $this->record($kind, $year, $recordKeys));
		$known = array_values(array_filter(array_map(static fn (string $key): ?LifeEvent => $events[$key] ?? null, $keys)));
		if (array_any($known, static fn (LifeEvent $k): bool => !$event->refines($k))) {
			return;
		}

		// A register entry with the day refines the fact with only the year ("* 1921" and the baptism of 7. 5. 1921).
		$events = array_filter($events, static fn (LifeEvent $e): bool => !in_array($e, $known, true));
		foreach ($keys as $key) {
			$events[$key] = $event;
		}
	}

	/** @param list<string> $keys */
	private function record(LifeEventKind $kind, int $year, array $keys): ?Record
	{
		foreach ($this->repository->recordsByKeys($keys) as $record) {
			if ($record->kind === $kind->recordKind() && $record->year() === $year) {
				return $record;
			}
		}

		return null;
	}
}
