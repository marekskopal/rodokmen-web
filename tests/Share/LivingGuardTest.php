<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Share;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\SiteDataLoader;
use Rodokmen\Site\Share\LivingGuard;
use Rodokmen\Site\Tests\Support\Fixture;

/** Fixture: Antonín (* 2024) – his father Jan (1990 – ?) – Jan's father Josef (1960 – 2020). */
final class LivingGuardTest extends TestCase
{
	/** @return iterable<string, array{string, list<string>, list<string>, bool}> lifespan, facts, path below, may be living in 2026 */
	public static function people(): iterable
	{
		yield 'born recently' => ['* 2024', [], [], true];
		yield 'no death, born 99 years ago' => ['1927 – ?', [], [], true];
		yield 'no death, born 100 years ago' => ['1926 – ?', [], [], false];
		yield 'died young' => ['1990 – 2020', [], [], false];
		yield 'died, unsure year' => ['1950 – asi 2001', [], [], false];
		yield 'died, full date' => ['1990 – 3. 5. 2020', [], [], false];
		yield 'only the death is known' => ['† 2010', [], [], false];
		yield 'death among the facts' => ['1950', ['* 1950 Praha', '† 3. 5. 2001 Brno'], [], false];
		yield 'a range of birth years is no death' => ['1950/1951', [], [], true];
		yield 'unknown, father of Josef (1960)' => ['', [], ['josef-novak-1960', 'jan-novak-1990', 'antonin-novak-2024'], true];
		yield 'unknown, grandfather of Josef' => ['', [], ['otec', 'josef-novak-1960', 'jan-novak-1990', 'antonin-novak-2024'], false];
		yield 'unknown, years of descendants unknown too' => ['', [], ['neznamy'], true];
	}

	/**
	 * @param list<string> $facts
	 * @param list<string> $below
	 */
	#[DataProvider('people')]
	public function testMayBeLiving(string $years, array $facts, array $below, bool $expected): void
	{
		$data = Fixture::siteData();
		$people = $data['people'];
		self::assertIsArray($people);
		$people['osoba'] = ['k' => 99, 'slug' => 'osoba', 'name' => 'Osoba', 'y' => $years, 'facts' => $facts, 'path' => ['osoba', ...$below]];
		foreach (['otec', 'neznamy'] as $slug) {
			$people[$slug] = ['k' => 98, 'slug' => $slug, 'name' => 'Bez let', 'y' => ''];
		}
		$data['people'] = $people;

		$dir = Fixture::dataDir($data);

		try {
			$config = Fixture::config($dir);
			$repository = new Repository($config, new SiteDataLoader($config));
			$person = $repository->person('osoba');
			self::assertNotNull($person);

			self::assertSame($expected, new LivingGuard($repository)->mayBeLiving($person, 2026));
		} finally {
			Fixture::removeDir($dir);
		}
	}
}
