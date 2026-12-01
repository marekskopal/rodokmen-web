<?php

declare(strict_types=1);

namespace Rodokmen\Site\Data\Model;

/** Kind of a register entry (Record::$kind, the `druh` of the skill's data/zapisy.py). */
enum RecordKind: string
{
	case Birth = 'N';
	case Marriage = 'O';
	case Death = 'Z';
	case Index = 'I';
	case Census = 'S';
	case Other = 'J';

	/** The exporter passes the value on unchecked and reads a missing one as J, so does an unknown one here. */
	public static function fromExport(string $value): self
	{
		return self::tryFrom($value) ?? self::Other;
	}

	public function label(): string
	{
		return match ($this) {
			self::Birth => 'Křest',
			self::Marriage => 'Sňatek',
			self::Death => 'Úmrtí',
			self::Index => 'Rejstřík',
			self::Census => 'Sčítání lidu',
			self::Other => 'Jiný pramen',
		};
	}
}
