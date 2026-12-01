<?php

declare(strict_types=1);

namespace Rodokmen\Site\News;

use Rodokmen\Site\Data\Model\Document;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Model\Record;
use Rodokmen\Site\Data\Model\Story;

/** A news entry with the persons, entries, photos and stories it names, as far as the current data still have them. */
final readonly class NewsSummary
{
	public function __construct(
		public NewsEntry $entry,
		/** @var list<Person> */
		public array $people,
		/** @var list<Person> */
		public array $documented,
		/** @var list<Record> */
		public array $records,
		/** @var list<Document> */
		public array $documents,
		/** @var list<Story> */
		public array $stories,
		/** @var list<Story> */
		public array $changedStories,
	) {
	}

	public function isEmpty(): bool
	{
		return $this->people === [] && $this->documented === [] && $this->records === [] && $this->documents === []
			&& $this->stories === [] && $this->changedStories === [];
	}

	/**
	 * What the entry added in short, e.g. ["4 noví předci", "11 nových zápisů", "1 doplněný příběh"].
	 *
	 * @return list<string>
	 */
	public function phrases(): array
	{
		$phrases = [
			self::plural(count($this->people), 'nový předek', 'noví předci', 'nových předků'),
			self::plural(
				count($this->documented),
				'předek nově doložený zápisem',
				'předci nově doložení zápisem',
				'předků nově doložených zápisem',
			),
			self::plural(count($this->records), 'nový zápis', 'nové zápisy', 'nových zápisů'),
			self::plural(count($this->documents), 'nová fotografie', 'nové fotografie', 'nových fotografií'),
			self::plural(count($this->stories), 'nový příběh', 'nové příběhy', 'nových příběhů'),
			self::plural(count($this->changedStories), 'doplněný příběh', 'doplněné příběhy', 'doplněných příběhů'),
		];

		return array_values(array_filter($phrases, static fn (?string $phrase): bool => $phrase !== null));
	}

	/**
	 * New and newly documented persons, the new ones first, without duplicates.
	 *
	 * @return list<Person>
	 */
	public function persons(): array
	{
		$persons = [];
		foreach ([...$this->people, ...$this->documented] as $person) {
			$persons[$person->slug] ??= $person;
		}

		return array_values($persons);
	}

	private static function plural(int $n, string $one, string $few, string $many): ?string
	{
		if ($n === 0) {
			return null;
		}

		return $n . ' ' . ($n === 1 ? $one : ($n <= 4 ? $few : $many));
	}
}
