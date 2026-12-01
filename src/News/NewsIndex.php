<?php

declare(strict_types=1);

namespace Rodokmen\Site\News;

use Rodokmen\Site\Data\ArrayReader;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;
use const SORT_STRING;

/**
 * What the news compare between two versions of the data: the persons with their evidence, the register entries,
 * the family photos and the stories with a fingerprint of their text.
 */
final readonly class NewsIndex
{
	/** Evidence of a person documented by a register entry (Person::$st). */
	public const Documented = 'doc';

	/**
	 * @param array<string, string> $people slug => evidence (doc, prob, fam, mh, unk)
	 * @param list<string> $records record keys
	 * @param list<string> $documents image keys of the family photos and documents
	 * @param array<string, string> $stories story address => fingerprint of its title, lead and text
	 */
	public function __construct(public array $people, public array $records, public array $documents, public array $stories,)
	{
	}

	/**
	 * The same index whatever the order of the data, so that its hash changes only with the content.
	 *
	 * @param array<string, string> $people
	 * @param list<string> $records
	 * @param list<string> $documents
	 * @param array<string, string> $stories
	 */
	public static function of(array $people, array $records, array $documents, array $stories): self
	{
		ksort($people, SORT_STRING);
		ksort($stories, SORT_STRING);
		$records = array_values(array_unique($records));
		$documents = array_values(array_unique($documents));
		sort($records, SORT_STRING);
		sort($documents, SORT_STRING);

		return new self($people, $records, $documents, $stories);
	}

	public static function fromReader(ArrayReader $r): self
	{
		return self::of($r->stringMap('people'), $r->stringList('records'), $r->stringList('documents'), $r->stringMap('stories'));
	}

	public function hash(): string
	{
		return sha1(json_encode($this->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
	}

	/** What this index has that the older one did not, as the news entry $id. */
	public function changesSince(self $old, int $id, int $time): NewsEntry
	{
		$documented = [];
		foreach ($this->people as $slug => $evidence) {
			$before = $old->people[$slug] ?? null;
			if ($evidence === self::Documented && $before !== null && $before !== self::Documented) {
				$documented[] = $slug;
			}
		}

		$changedStories = [];
		foreach ($this->stories as $url => $fingerprint) {
			if (isset($old->stories[$url]) && $old->stories[$url] !== $fingerprint) {
				$changedStories[] = $url;
			}
		}

		return new NewsEntry(
			id: $id,
			time: $time,
			before: $old->hash(),
			after: $this->hash(),
			people: array_map('strval', array_keys(array_diff_key($this->people, $old->people))),
			documented: $documented,
			records: array_values(array_diff($this->records, $old->records)),
			documents: array_values(array_diff($this->documents, $old->documents)),
			stories: array_map('strval', array_keys(array_diff_key($this->stories, $old->stories))),
			changedStories: $changedStories,
		);
	}

	/** @return array{people: array<string, string>, records: list<string>, documents: list<string>, stories: array<string, string>} */
	public function toArray(): array
	{
		return ['people' => $this->people, 'records' => $this->records, 'documents' => $this->documents, 'stories' => $this->stories];
	}
}
