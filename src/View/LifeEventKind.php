<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Model\RecordKind;

/** The kind of a life event an anniversary remembers. */
enum LifeEventKind: string
{
	case Birth = 'birth';
	case Baptism = 'baptism';
	case Marriage = 'marriage';
	case Death = 'death';

	/** The kind of the event in a GEDCOM tag of FactParser::event() (BIRT, CHR, MARR, DEAT). */
	public static function fromTag(string $tag): ?self
	{
		return match ($tag) {
			'BIRT' => self::Birth,
			'CHR' => self::Baptism,
			'MARR' => self::Marriage,
			'DEAT' => self::Death,
			default => null,
		};
	}

	/**
	 * What a person has only one of: a birth (or baptism), a death, a marriage in a year (the same wedding comes from
	 * both spouses and from the family, not always with the same precision).
	 */
	public function slot(Person $person, int $year): string
	{
		return match ($this) {
			self::Birth, self::Baptism => 'birth ' . $person->slug,
			self::Death => 'death ' . $person->slug,
			self::Marriage => 'marriage ' . $person->slug . ' ' . $year,
		};
	}

	/** The register entry that documents the event. */
	public function recordKind(): RecordKind
	{
		return match ($this) {
			self::Birth, self::Baptism => RecordKind::Birth,
			self::Marriage => RecordKind::Marriage,
			self::Death => RecordKind::Death,
		};
	}

	/** The verb of the sentence "před 200 lety se narodil …", in the person's gender (plural for a couple). */
	public function verb(Person $person, bool $couple): string
	{
		$female = $person->isFemale();

		return match ($this) {
			self::Birth => $female ? 'se narodila' : 'se narodil',
			self::Baptism => $female ? 'byla pokřtěna' : 'byl pokřtěn',
			self::Marriage => $couple ? 'se vzali' : ($female ? 'se vdala' : 'se oženil'),
			self::Death => $female ? 'zemřela' : 'zemřel',
		};
	}
}
