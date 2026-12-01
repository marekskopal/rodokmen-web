<?php

declare(strict_types=1);

namespace Rodokmen\Site\News;

use Rodokmen\Site\Data\ArrayReader;

/** What one change of the data added: new persons, register entries, photos and stories. */
final readonly class NewsEntry
{
	public function __construct(
		/** Grows with every entry and is never used again, even after a rollback removed the entry. */
		public int $id,
		/** When the website noticed the change (Unix time). */
		public int $time,
		/** Hash of the index before the change: data with this hash again mean the change was rolled back. */
		public string $before,
		public string $after,
		/** @var list<string> slugs of new persons */
		public array $people,
		/** @var list<string> slugs of persons newly documented by a register entry */
		public array $documented,
		/** @var list<string> keys of new register entries */
		public array $records,
		/** @var list<string> image keys of new family photos and documents */
		public array $documents,
		/** @var list<string> addresses of new stories */
		public array $stories,
		/** @var list<string> addresses of stories whose text changed */
		public array $changedStories,
	) {
	}

	public function isEmpty(): bool
	{
		return $this->people === [] && $this->documented === [] && $this->records === [] && $this->documents === []
			&& $this->stories === [] && $this->changedStories === [];
	}

	public static function fromReader(ArrayReader $r): self
	{
		return new self(
			$r->int('id'),
			$r->int('time'),
			$r->string('before'),
			$r->string('after'),
			$r->stringList('people'),
			$r->stringList('documented'),
			$r->stringList('records'),
			$r->stringList('documents'),
			$r->stringList('stories'),
			$r->stringList('changedStories'),
		);
	}

	/** @return array<string, int|string|list<string>> */
	public function toArray(): array
	{
		return [
			'id' => $this->id,
			'time' => $this->time,
			'before' => $this->before,
			'after' => $this->after,
			'people' => $this->people,
			'documented' => $this->documented,
			'records' => $this->records,
			'documents' => $this->documents,
			'stories' => $this->stories,
			'changedStories' => $this->changedStories,
		];
	}
}
