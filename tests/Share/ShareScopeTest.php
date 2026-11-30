<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Share;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Data\Model\Story;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\SiteDataLoader;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\Share\Share;
use Rodokmen\Site\Share\ShareScope;
use Rodokmen\Site\Share\ShareStory;
use Rodokmen\Site\Tests\Support\Fixture;

/** Fixture: Antonín (2024) – parents Jan (1990) and Marie (1992) – Jan's father Josef (1960–2020); stories of the
 * Nováks (main, /pribeh/novakovi) and of the Malýs (/pribeh/malovi). */
final class ShareScopeTest extends TestCase
{
	private string $dir;

	private Repository $repository;

	private Stories $stories;

	protected function setUp(): void
	{
		$this->dir = Fixture::dataDir();
		$config = Fixture::config($this->dir);
		$this->repository = new Repository($config, new SiteDataLoader($config));
		$this->stories = new Stories($this->repository);
	}

	protected function tearDown(): void
	{
		Fixture::removeDir($this->dir);
	}

	public function testStories(): void
	{
		$titles = fn (ShareStory $story, ?string $line = null): array => array_map(
			static fn (Story $s): string => $s->title,
			$this->scope(new Share('0123456789abcdef', '', 1, null, $story, $line, 'jan-novak-1990'))->stories(),
		);

		self::assertSame([], $titles(ShareStory::None));
		self::assertSame(['Příběh Nováků'], $titles(ShareStory::Main));
		self::assertSame(['Příběh Malých'], $titles(ShareStory::Line, 'malovi'));
		self::assertSame(['Příběh Nováků', 'Příběh Malých'], $titles(ShareStory::All));
		self::assertSame([], $titles(ShareStory::Line, 'zmizeli'), 'a line that is gone shares nothing');
	}

	public function testAncestorsWithoutDescendants(): void
	{
		$scope = $this->scope(self::ancestors('jan-novak-1990'));

		self::assertSame(['jan-novak-1990' => 0, 'josef-novak-1960' => 1], $scope->ancestors());
		self::assertTrue($scope->allowsPerson('josef-novak-1960'));
		self::assertFalse($scope->allowsPerson('antonin-novak-2024'), 'the child is not shared');
		self::assertFalse($scope->allowsPerson('marie-mala-1992'), 'nor the spouse');
		self::assertFalse($scope->allowsPerson(null));
	}

	public function testDepthLimitsTheGenerations(): void
	{
		self::assertSame(
			['antonin-novak-2024' => 0, 'jan-novak-1990' => 1, 'marie-mala-1992' => 1],
			$this->scope(self::ancestors('antonin-novak-2024', 1))->ancestors(),
		);
		self::assertCount(4, $this->scope(self::ancestors('antonin-novak-2024'))->ancestors());
	}

	public function testPersonGoneFromTheData(): void
	{
		$scope = $this->scope(self::ancestors('zmizely'));

		self::assertNull($scope->root());
		self::assertSame([], $scope->ancestors());
		self::assertNull($scope->startUrl());
		self::assertFalse($scope->allowsPath('/predci'));
	}

	public function testStartUrl(): void
	{
		self::assertSame(
			'/pribeh/novakovi',
			$this->scope(new Share('0123456789abcdef', '', 1, null, ShareStory::All, ancestorsRoot: 'jan-novak-1990'))->startUrl(),
		);
		self::assertSame('/predci/jan-novak-1990', $this->scope(self::ancestors('jan-novak-1990'))->startUrl());
	}

	public function testAllowedPaths(): void
	{
		$scope = $this->scope(new Share('0123456789abcdef', '', 1, null, ShareStory::Line, 'malovi', 'jan-novak-1990'));

		self::assertTrue($scope->allowsPath('/pribeh/malovi'));
		self::assertFalse($scope->allowsPath('/pribeh/novakovi'));
		self::assertFalse($scope->allowsPath('/pribeh'), 'the main story is not shared');
		self::assertFalse($scope->allowsPath('/pribehy'), 'one story has no list');
		self::assertFalse($scope->allowsPath('/predci'), 'shows the home person of the family');
		self::assertTrue($scope->allowsPath('/predci/josef-novak-1960'));
		self::assertFalse($scope->allowsPath('/predci/antonin-novak-2024'));
		self::assertFalse($scope->allowsPath('/predci/josef-novak-1960/tisk'));
		self::assertFalse($scope->allowsPath('/osoba/josef-novak-1960'));
		self::assertFalse($scope->allowsPath('/'));
		self::assertFalse($scope->allowsPath('/sdileni'));

		$all = $this->scope(new Share('0123456789abcdef', '', 1, null, ShareStory::All));
		self::assertTrue($all->allowsPath('/pribeh'), 'redirects to the main story');
		self::assertTrue($all->allowsPath('/pribehy'));
		self::assertFalse($all->allowsPath('/predci'), 'no ancestors shared');
	}

	public function testHidesDetailsOfPersonsWhoMayBeLiving(): void
	{
		$hidden = fn (Share $share, string $slug): bool => $this->scope($share)->hidesDetailsOf(
			$this->repository->person($slug) ?? self::fail(),
		);

		self::assertTrue($hidden(self::ancestors('jan-novak-1990'), 'jan-novak-1990'));
		self::assertFalse($hidden(self::ancestors('jan-novak-1990'), 'josef-novak-1960'), 'died');
		self::assertFalse(
			$hidden(new Share('0123456789abcdef', '', 1, null, ancestorsRoot: 'jan-novak-1990', hideLiving: false), 'jan-novak-1990'),
		);
	}

	private function scope(Share $share): ShareScope
	{
		return new ShareScope($share, $this->repository, $this->stories, 2026);
	}

	private static function ancestors(string $root, ?int $depth = null): Share
	{
		return new Share('0123456789abcdef', '', 1, null, ancestorsRoot: $root, ancestorsDepth: $depth);
	}
}
