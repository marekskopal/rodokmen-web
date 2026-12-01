<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Data\Model;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Data\ArrayReader;
use Rodokmen\Site\Data\Model\Record;
use Rodokmen\Site\Data\Model\RecordKind;

final class RecordKindTest extends TestCase
{
	public function testFromExport(): void
	{
		self::assertSame(RecordKind::Birth, RecordKind::fromExport('N'));
		self::assertSame(RecordKind::Census, RecordKind::fromExport('S'));
		// Like a missing druh in the exporter: another source.
		self::assertSame(RecordKind::Other, RecordKind::fromExport('X'));
	}

	public function testRecordKind(): void
	{
		$record = Record::fromReader(ArrayReader::of(['key' => 'k', 'kind' => 'Z', 'title' => 'Úmrtí']));

		self::assertSame(RecordKind::Death, $record->kind);
	}

	public function testLabel(): void
	{
		self::assertSame('Křest', RecordKind::Birth->label());
		self::assertSame('Úmrtí', RecordKind::Death->label());
		self::assertSame('Jiný pramen', RecordKind::Other->label());
	}
}
