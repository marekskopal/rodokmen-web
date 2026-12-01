<?php

declare(strict_types=1);

namespace Rodokmen\Site\News;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Rodokmen\Site\Data\Model\Document;
use Rodokmen\Site\Data\Model\Evidence;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Model\Record;
use Rodokmen\Site\Data\Model\Story;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\Stories;

/**
 * What the research added since the earlier uploads of the data ("Novinky"). The website notices a change of the data
 * itself when the news are shown – whether the data came over the sync API, rsync or a copy – and compares them with
 * the ones it saw before (NewsStore).
 */
final class News
{
	/** The newest entry the visitor has seen (on /novinky). */
	public const CookieName = 'rk_news';

	private ?NewsHistory $history = null;

	/** @var array<string, Story>|null by address */
	private ?array $storiesByUrl = null;

	/** @var array<string, Document>|null by image key */
	private ?array $documentsByImg = null;

	public function __construct(
		private readonly Repository $repository,
		private readonly Stories $stories,
		private readonly NewsStore $store,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * The news entries up to date with the current data, newest first.
	 *
	 * @return list<NewsEntry>
	 */
	public function entries(?int $now = null): array
	{
		return $this->history($now)->entries;
	}

	/**
	 * The news entries with what the current data still have of them, newest first; entries with nothing left
	 * (e.g. a person renamed since) are left out.
	 *
	 * @return list<NewsSummary>
	 */
	public function summaries(?int $now = null): array
	{
		return array_values(array_filter(
			array_map($this->summary(...), $this->entries($now)),
			static fn (NewsSummary $summary): bool => !$summary->isEmpty(),
		));
	}

	/** The newest entry with something left in the current data (the home page), null when there is none. */
	public function latest(?int $now = null): ?NewsSummary
	{
		foreach ($this->entries($now) as $entry) {
			$summary = $this->summary($entry);
			if (!$summary->isEmpty()) {
				return $summary;
			}
		}

		return null;
	}

	/**
	 * Id of the newest entry the visitor has seen, 0 when none. A cookie newer than any entry ever written (the
	 * history was lost or restored from an older backup) counts as none, or the next entries would not be new.
	 */
	public function seen(ServerRequestInterface $request): int
	{
		$seen = $request->getCookieParams()[self::CookieName] ?? null;
		$seen = is_string($seen) && preg_match('/^[1-9]\d{0,9}$/', $seen) === 1 ? (int) $seen : 0;

		return $seen <= $this->history()->lastId ? $seen : 0;
	}

	/** The current data as the news compare them. */
	public function index(): NewsIndex
	{
		$stories = [];
		foreach ($this->stories->all() as $story) {
			$stories[$story->url()] = sha1($story->title . "\n" . $story->lead . "\n" . $story->text);
		}

		return NewsIndex::of(
			array_map(static fn (Person $person): string => $person->st->value, $this->repository->people()),
			array_map(static fn (Record $record): string => $record->key, $this->repository->records()),
			array_map(static fn (Document $document): string => $document->img, $this->repository->documents()),
			$stories,
		);
	}

	/** The history up to date with the current data, read once per request. */
	private function history(?int $now = null): NewsHistory
	{
		if ($this->history !== null) {
			return $this->history;
		}

		try {
			return $this->history = $this->store->refresh($this->index(), $now ?? time());
		} catch (NewsStoreException $e) {
			// The news must not break the home page: without a writable folder they stay as they were.
			$this->logger->warning('News: ' . $e->getMessage(), ['exception' => $e]);
		}

		try {
			return $this->history = $this->store->history();
		} catch (NewsStoreException) {
			return $this->history = NewsHistory::empty();
		}
	}

	private function summary(NewsEntry $entry): NewsSummary
	{
		if ($this->storiesByUrl === null) {
			$this->storiesByUrl = [];
			foreach ($this->stories->all() as $story) {
				$this->storiesByUrl[$story->url()] = $story;
			}
		}
		if ($this->documentsByImg === null) {
			$this->documentsByImg = [];
			foreach ($this->repository->documents() as $document) {
				$this->documentsByImg[$document->img] = $document;
			}
		}
		$stories = $this->storiesByUrl;
		$documents = $this->documentsByImg;

		return new NewsSummary(
			$entry,
			$this->people($entry->people),
			// Only those still documented: a later correction may have made them probable again.
			array_values(array_filter(
				$this->people($entry->documented),
				static fn (Person $person): bool => $person->st === Evidence::Documented,
			)),
			$this->repository->recordsByKeys($entry->records),
			self::pick($documents, $entry->documents),
			self::pick($stories, $entry->stories),
			self::pick($stories, $entry->changedStories),
		);
	}

	/**
	 * @param list<string> $slugs
	 * @return list<Person>
	 */
	private function people(array $slugs): array
	{
		$people = self::pick($this->repository->people(), $slugs);
		// Closest to the home person first (Kekulé number), as in the generations; the home page shows only a few.
		usort($people, static fn (Person $a, Person $b): int => $a->k <=> $b->k);

		return $people;
	}

	/**
	 * @param array<string, T> $items
	 * @param list<string> $keys
	 * @return list<T>
	 * @template T
	 */
	private static function pick(array $items, array $keys): array
	{
		$picked = [];
		foreach ($keys as $key) {
			if (isset($items[$key])) {
				$picked[] = $items[$key];
			}
		}

		return $picked;
	}
}
