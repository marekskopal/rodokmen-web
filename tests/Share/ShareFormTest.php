<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Share;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\SiteDataLoader;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\Share\Share;
use Rodokmen\Site\Share\ShareForm;
use Rodokmen\Site\Share\ShareStory;
use Rodokmen\Site\Tests\Support\Fixture;

/** Fixture: the main story of the Nováks (line novakovi), the story of the Malýs (malovi), persons Antonín, Jan, Marie, Josef. */
final class ShareFormTest extends TestCase
{
	private const Now = 1800000000;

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

	public function testPrefilledFromTheShareButtons(): void
	{
		$form = ShareForm::prefilled(['pribeh' => 'rod:malovi', 'predci' => 'jan-novak-1990', 'x' => ['array']]);

		self::assertSame('rod:malovi', $form->story);
		self::assertSame('jan-novak-1990', $form->root);
		self::assertTrue($form->hideLiving, 'hiding the living is the default');
		self::assertSame(ShareForm::DefaultValidity, $form->validity);
	}

	public function testValidShare(): void
	{
		$share = $this->submit([
			'popis' => '  teta Jana ',
			'pribeh' => 'rod:malovi',
			'predci' => 'jan-novak-1990',
			'hloubka' => '2',
			'platnost' => '7',
		]);

		self::assertInstanceOf(Share::class, $share);
		self::assertSame('teta Jana', $share->label);
		self::assertSame(ShareStory::Line, $share->story);
		self::assertSame('malovi', $share->storyLine);
		self::assertSame('jan-novak-1990', $share->ancestorsRoot);
		self::assertSame(2, $share->ancestorsDepth);
		self::assertFalse($share->hideLiving, 'an unticked box');
		self::assertSame(self::Now + 7 * 86400, $share->expires);
		self::assertSame(self::Now, $share->created);
	}

	/** @return iterable<string, array{string, ShareStory}> */
	public static function stories(): iterable
	{
		yield 'main' => ['hlavni', ShareStory::Main];
		yield 'the main story chosen by its line' => ['rod:novakovi', ShareStory::Main];
		yield 'all' => ['vse', ShareStory::All];
	}

	#[DataProvider('stories')]
	public function testStoryChoices(string $value, ShareStory $expected): void
	{
		$share = $this->submit(['pribeh' => $value, 'platnost' => '0']);

		self::assertInstanceOf(Share::class, $share);
		self::assertSame($expected, $share->story);
		self::assertNull($share->storyLine);
		self::assertNull($share->expires, 'without limit');
	}

	public function testDepthOnlyWithAPerson(): void
	{
		$share = $this->submit(['pribeh' => 'hlavni', 'hloubka' => '3', 'platnost' => '1']);

		self::assertInstanceOf(Share::class, $share);
		self::assertNull($share->ancestorsDepth);
	}

	public function testExpiryOnADate(): void
	{
		$tomorrow = date('Y-m-d', self::Now + 86400);
		$share = $this->submit(['pribeh' => 'hlavni', 'platnost' => 'datum', 'datum' => $tomorrow]);

		self::assertInstanceOf(Share::class, $share);
		self::assertSame(date('Y-m-d 23:59:59', self::Now + 86400), date('Y-m-d H:i:s', (int) $share->expires));
	}

	/** @return iterable<string, array{array<string, string>, string, non-empty-string}> fields, field with the error, message */
	public static function invalidForms(): iterable
	{
		yield 'nothing shared' => [['platnost' => '7'], 'pribeh', 'Vyberte příběh nebo předky'];
		yield 'unknown story' => [['pribeh' => 'rod:zmizeli', 'platnost' => '7'], 'pribeh', 'Takový příběh tu není.'];
		yield 'unknown person' => [['predci' => 'nikdo', 'platnost' => '7'], 'predci', 'Taková osoba tu není.'];
		yield 'depth out of range' => [['predci' => 'jan-novak-1990', 'hloubka' => '99', 'platnost' => '7'], 'hloubka', 'Vyberte počet generací.'];
		yield 'unknown validity' => [['pribeh' => 'hlavni', 'platnost' => '5'], 'platnost', 'Vyberte platnost.'];
		yield 'date in the past' => [['pribeh' => 'hlavni', 'platnost' => 'datum', 'datum' => '2020-01-01'], 'platnost', 'Zadejte datum v budoucnosti.'];
		yield 'no date' => [['pribeh' => 'hlavni', 'platnost' => 'datum', 'datum' => '31. 12. 2030'], 'platnost', 'Zadejte datum v budoucnosti.'];
		yield 'long label' => [['popis' => str_repeat('a', 81), 'pribeh' => 'hlavni', 'platnost' => '7'], 'popis', 'Nejvýš 80 znaků.'];
	}

	/**
	 * @param array<string, string> $fields
	 * @param non-empty-string $message
	 */
	#[DataProvider('invalidForms')]
	public function testInvalidForm(array $fields, string $field, string $message): void
	{
		$form = $this->submit($fields);

		self::assertInstanceOf(ShareForm::class, $form);
		self::assertStringStartsWith($message, $form->errors[$field] ?? '');
	}

	/** @param array<string, string> $fields */
	private function submit(array $fields): ShareForm|Share
	{
		return ShareForm::submitted($fields)->validate($this->repository, $this->stories, self::Now);
	}
}
