<?php

declare(strict_types=1);

namespace Rodokmen\Site\News;

use Rodokmen\Site\Data\ArrayReader;

/** The news entries, newest first, and the hash of the data they are up to date with. */
final readonly class NewsHistory
{
	/** Older entries are dropped. */
	public const MaxEntries = 50;

	public function __construct(
		/** Hash of the index of the data the history knows (null before the first look at the data). */
		public ?string $hash,
		/** Id of the newest entry ever written, also when a rollback removed it. */
		public int $lastId,
		/** @var list<NewsEntry> newest first */
		public array $entries,
	) {
	}

	public static function empty(): self
	{
		return new self(null, 0, []);
	}

	/**
	 * The history after the data became $current; $previous is the index the history was up to date with (null when
	 * it is not known).
	 *
	 * - The first look at the data only remembers them: everything would be "new" otherwise.
	 * - Data that are again what they were before the newest entry (a rollback) remove that entry.
	 * - Otherwise what $current added is a new entry, unless it added nothing (e.g. only facts were corrected).
	 */
	public function withIndex(NewsIndex $current, ?NewsIndex $previous, int $now): self
	{
		$hash = $current->hash();
		if ($hash === $this->hash) {
			return $this;
		}

		// Before the snapshot check: a rollback is recognised by the hash alone, also when the snapshot is lost.
		$newest = $this->entries[0] ?? null;
		if ($newest !== null && $newest->before === $hash) {
			return new self($hash, $this->lastId, array_slice($this->entries, 1));
		}

		if ($previous === null || $this->hash === null) {
			return new self($hash, $this->lastId, $this->entries);
		}

		$entry = $current->changesSince($previous, $this->lastId + 1, $now);
		if ($entry->isEmpty()) {
			return new self($hash, $this->lastId, $this->entries);
		}

		return new self($hash, $entry->id, array_slice([$entry, ...$this->entries], 0, self::MaxEntries));
	}

	public static function fromReader(ArrayReader $r): self
	{
		return new self(
			$r->nullableString('hash'),
			$r->int('lastId', 0),
			array_map(NewsEntry::fromReader(...), $r->list('entries')),
		);
	}

	/** @return array{hash: string|null, lastId: int, entries: list<array<string, int|string|list<string>>>} */
	public function toArray(): array
	{
		return [
			'hash' => $this->hash,
			'lastId' => $this->lastId,
			'entries' => array_map(static fn (NewsEntry $entry): array => $entry->toArray(), $this->entries),
		];
	}
}
