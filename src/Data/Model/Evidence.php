<?php

declare(strict_types=1);

namespace Rodokmen\Site\Data\Model;

/** How a person is documented (Person::$st, the `st` of the skill's data/osoby.py). */
enum Evidence: string
{
	case Documented = 'doc';
	case Probable = 'prob';
	case Family = 'fam';
	case ForeignTree = 'mh';
	case Unknown = 'unk';

	/**
	 * The skill's exporter passes the value on unchecked, so a value it does not know (a typo in osoby.py) counts
	 * as unknown, as the exporter's own description of it is empty.
	 */
	public static function fromExport(string $value): self
	{
		return self::tryFrom($value) ?? self::Unknown;
	}

	/** Short label for the badge next to the years. */
	public function label(): string
	{
		return match ($this) {
			self::Documented => 'doloženo',
			self::Probable => 'pravděpodobné',
			self::Family => 'od rodiny',
			self::ForeignTree => 'cizí strom',
			self::Unknown => 'neznámé',
		};
	}

	/** Full description, for the legend, the mark on person cards and the GEDCOM export. */
	public function description(): string
	{
		return match ($this) {
			self::Documented => 'doloženo matrikou',
			self::Probable => 'pravděpodobné',
			self::Family => 'údaj od rodiny',
			self::ForeignTree => 'jen z cizího rodokmenu',
			self::Unknown => 'neznámé',
		};
	}

	/** Only probable or taken from somebody else's tree: drawn paler in the fan chart and on the poster. */
	public function isUncertain(): bool
	{
		return $this === self::Probable || $this === self::ForeignTree;
	}
}
