<?php

declare(strict_types=1);

namespace Rodokmen\Site\Data\Model;

use Rodokmen\Site\Data\ArrayReader;
use Rodokmen\Site\Data\Year;

/** Ancestor of the default person (one Kekulé number of data/osoby.py). */
final readonly class Person
{
	public function __construct(
		public int $k,
		public string $slug,
		public string $name,
		/** Lifespan as written, e.g. "1746 – 1801". */
		public string $y,
		public string $years,
		public Evidence $st,
		public string $status,
		public int $gen,
		/** M or F. */
		public string $sex,
		/** Relation word from the default person. */
		public string $rel,
		public ?int $line,
		/** @var list<string> */
		public array $facts,
		public string $note,
		/** @var list<string> record keys */
		public array $records,
		public ?string $father,
		public ?string $mother,
		public bool $fatherUnknown,
		public bool $motherUnknown,
		public ?string $child,
		public ?string $spouse,
		public ?string $family,
		public ?string $ownFamily,
		/** @var list<string> slugs down to the tree root */
		public array $path,
		/** @var list<Side> */
		public array $side,
		/** @var list<PersonDocument> */
		public array $docs,
		/** @var list<string> */
		public array $children,
		/** @var list<Alias> */
		public array $also,
		public ?string $lineSlug,
	) {
	}

	public static function fromReader(ArrayReader $r): self
	{
		return new self(
			$r->int('k'),
			$r->string('slug'),
			$r->string('name'),
			$r->string('y', ''),
			$r->string('years', ''),
			Evidence::fromExport($r->string('st', Evidence::Unknown->value)),
			$r->string('status', ''),
			$r->int('gen', 0),
			$r->string('sex', 'M'),
			$r->string('rel', ''),
			$r->nullableInt('line'),
			$r->stringList('facts'),
			$r->string('note', ''),
			$r->stringList('records'),
			$r->nullableString('father'),
			$r->nullableString('mother'),
			$r->bool('fatherUnknown', false),
			$r->bool('motherUnknown', false),
			$r->nullableString('child'),
			$r->nullableString('spouse'),
			$r->nullableString('family'),
			$r->nullableString('ownFamily'),
			$r->stringList('path'),
			array_map(Side::fromReader(...), $r->list('side')),
			array_map(PersonDocument::fromReader(...), $r->list('docs')),
			$r->stringList('children'),
			array_map(Alias::fromReader(...), $r->list('also')),
			$r->nullableString('lineSlug'),
		);
	}

	public function isFemale(): bool
	{
		return $this->sex === 'F';
	}

	/**
	 * Relation without the chain of "pra" the exporter adds in brackets from the 6th generation on
	 * ("předek v 7. generaci (prapraprapradědeček)" → "předek v 7. generaci"), for tables with a narrow column.
	 */
	public function shortRel(): string
	{
		return preg_replace('/\s*\((?:pra){2,}[^()]*\)$/u', '', $this->rel) ?? $this->rel;
	}

	/** Year of birth from the lifespan, or null; a lifespan with only the death ("? – 1801", "† 1801") has none. */
	public function birthYear(): ?int
	{
		// A hyphen between spaces stands for the dash too, as in LivingGuard and FanYears.
		$birth = preg_split('/–|\s-\s/u', $this->y, 2)[0] ?? $this->y;

		return str_contains($birth, '†') ? null : Year::first($birth);
	}

	/**
	 * Year of death from the lifespan ("1746 – 1801", "† 1801", "1680 – před 1740"), or null for a living or unknown
	 * death ("1990 – ?", "* 1895").
	 */
	public function deathYear(): ?int
	{
		$span = preg_split('/–|\s-\s/u', $this->y, 2);
		if ($span !== false && isset($span[1])) {
			return Year::first($span[1]);
		}

		$at = mb_strpos($this->y, '†');

		return $at === false ? null : Year::first(mb_substr($this->y, $at));
	}

	/** @return list<Side> */
	public function siblings(): array
	{
		return array_values(array_filter($this->side, static fn (Side $s): bool => $s->isSibling()));
	}

	/** @return list<Side> */
	public function otherRelatives(): array
	{
		return array_values(array_filter($this->side, static fn (Side $s): bool => !$s->isSibling()));
	}
}
