<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Data\Model;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Data\ArrayReader;
use Rodokmen\Site\Data\Model\Evidence;
use Rodokmen\Site\Data\Model\Person;

final class EvidenceTest extends TestCase
{
	public function testFromExport(): void
	{
		self::assertSame(Evidence::Documented, Evidence::fromExport('doc'));
		self::assertSame(Evidence::ForeignTree, Evidence::fromExport('mh'));
		// The exporter passes a typo from osoby.py on unchecked.
		self::assertSame(Evidence::Unknown, Evidence::fromExport('dok'));
		self::assertSame(Evidence::Unknown, Evidence::fromExport(''));
	}

	public function testPersonWithoutEvidenceIsUnknown(): void
	{
		$person = Person::fromReader(ArrayReader::of(['k' => 2, 'slug' => 'otec', 'name' => 'Otec']));

		self::assertSame(Evidence::Unknown, $person->st);
	}

	public function testLabels(): void
	{
		self::assertSame('doloženo', Evidence::Documented->label());
		self::assertSame('cizí strom', Evidence::ForeignTree->label());
		self::assertSame('doloženo matrikou', Evidence::Documented->description());
		self::assertSame('jen z cizího rodokmenu', Evidence::ForeignTree->description());
		self::assertSame('neznámé', Evidence::Unknown->description());
	}

	public function testUncertain(): void
	{
		self::assertSame(
			[Evidence::Probable, Evidence::ForeignTree],
			array_values(array_filter(Evidence::cases(), static fn (Evidence $evidence): bool => $evidence->isUncertain())),
		);
	}
}
