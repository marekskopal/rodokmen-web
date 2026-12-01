<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\News;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\News\NewsHistory;
use Rodokmen\Site\News\NewsIndex;

final class NewsHistoryTest extends TestCase
{
	public function testFirstLookOnlyRemembersTheData(): void
	{
		$index = self::index();
		$history = NewsHistory::empty()->withIndex($index, null, 1000);

		self::assertSame($index->hash(), $history->hash);
		self::assertSame([], $history->entries);
		self::assertSame(0, $history->lastId);
	}

	public function testUnchangedDataKeepTheHistory(): void
	{
		$history = self::started();

		self::assertSame($history, $history->withIndex(self::index(), self::index(), 2000));
	}

	public function testIndexDoesNotDependOnTheOrder(): void
	{
		$a = NewsIndex::of(['b' => 'doc', 'a' => 'prob'], ['z2', 'z1'], ['f2', 'f1'], ['/pribeh' => 'x']);
		$b = NewsIndex::of(['a' => 'prob', 'b' => 'doc'], ['z1', 'z2', 'z1'], ['f1', 'f2'], ['/pribeh' => 'x']);

		self::assertSame($a->hash(), $b->hash());
	}

	public function testChangeBecomesAnEntry(): void
	{
		$history = self::started();
		$changed = NewsIndex::of(
			['jan' => 'doc', 'marie' => 'doc', 'josef' => 'prob', 'anna' => 'prob'],
			['z1', 'z2'],
			['foto1', 'foto2'],
			['/pribeh' => 'changed', '/pribeh/malovi' => 'new'],
		);

		$updated = $history->withIndex($changed, self::index(), 2000);

		self::assertSame($changed->hash(), $updated->hash);
		self::assertSame(1, $updated->lastId);
		self::assertCount(1, $updated->entries);
		$entry = $updated->entries[0];
		self::assertSame(1, $entry->id);
		self::assertSame(2000, $entry->time);
		self::assertSame(self::index()->hash(), $entry->before);
		self::assertSame($changed->hash(), $entry->after);
		self::assertSame(['anna'], $entry->people, 'a new person');
		self::assertSame(['marie'], $entry->documented, 'probable before, documented now; josef stays probable');
		self::assertSame(['z2'], $entry->records);
		self::assertSame(['foto2'], $entry->documents);
		self::assertSame(['/pribeh/malovi'], $entry->stories);
		self::assertSame(['/pribeh'], $entry->changedStories);
	}

	public function testChangeWithoutNewsIsNoEntry(): void
	{
		$history = self::started();
		// A person removed (e.g. a wrong ancestor) is no news; the history is up to date with the data all the same.
		$changed = NewsIndex::of(['jan' => 'doc'], ['z1'], ['foto1'], ['/pribeh' => 'a']);

		$updated = $history->withIndex($changed, self::index(), 2000);

		self::assertSame([], $updated->entries);
		self::assertSame($changed->hash(), $updated->hash);
	}

	public function testRollbackRemovesTheNewestEntryAndItsIdIsNotUsedAgain(): void
	{
		$history = self::started();
		$changed = self::withPerson('anna');
		$updated = $history->withIndex($changed, self::index(), 2000);

		$rolledBack = $updated->withIndex(self::index(), $changed, 3000);
		self::assertSame([], $rolledBack->entries);
		self::assertSame(self::index()->hash(), $rolledBack->hash);
		self::assertSame(1, $rolledBack->lastId);

		$again = $rolledBack->withIndex($changed, self::index(), 4000);
		self::assertCount(1, $again->entries);
		self::assertSame(2, $again->entries[0]->id, 'a visitor who saw entry 1 must see this one as new');
		self::assertSame(4000, $again->entries[0]->time);
	}

	public function testRollbackIsRecognisedWithoutTheSnapshot(): void
	{
		$changed = self::withPerson('anna');
		$updated = self::started()->withIndex($changed, self::index(), 2000);

		$rolledBack = $updated->withIndex(self::index(), null, 3000);
		self::assertSame([], $rolledBack->entries);
		self::assertSame(self::index()->hash(), $rolledBack->hash);
	}

	public function testUnknownSnapshotOnlyRemembersTheData(): void
	{
		$history = self::started();
		$changed = self::withPerson('anna');

		$updated = $history->withIndex($changed, null, 2000);

		self::assertSame([], $updated->entries);
		self::assertSame($changed->hash(), $updated->hash);
	}

	public function testOldEntriesAreDropped(): void
	{
		$history = self::started();
		$previous = self::index();
		for ($i = 1; $i <= NewsHistory::MaxEntries + 2; $i++) {
			$current = self::withPerson('osoba-' . $i);
			$history = $history->withIndex($current, $previous, 1000 + $i);
			$previous = $current;
		}

		self::assertCount(NewsHistory::MaxEntries, $history->entries);
		self::assertSame(NewsHistory::MaxEntries + 2, $history->entries[0]->id, 'newest first');
		self::assertSame(3, $history->entries[NewsHistory::MaxEntries - 1]->id);
	}

	private static function index(): NewsIndex
	{
		return NewsIndex::of(['jan' => 'doc', 'marie' => 'prob', 'josef' => 'prob'], ['z1'], ['foto1'], ['/pribeh' => 'a']);
	}

	private static function withPerson(string $slug): NewsIndex
	{
		$index = self::index();

		return NewsIndex::of([...$index->people, $slug => 'prob'], $index->records, $index->documents, $index->stories);
	}

	private static function started(): NewsHistory
	{
		return NewsHistory::empty()->withIndex(self::index(), null, 1000);
	}
}
