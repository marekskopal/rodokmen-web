<?php

declare(strict_types=1);

namespace Rodokmen\Site\Data\Model;

use Rodokmen\Site\Data\ArrayReader;

/** Village or town where ancestors lived (map). */
final readonly class Place
{
	public function __construct(
		public string $name,
		public float $lat,
		public float $lon,
		/** @var list<PlaceLine> */
		public array $lines,
		/** @var list<int> first and last year */
		public array $years,
		public bool $hypothesis,
	) {
	}

	public static function fromReader(ArrayReader $r): self
	{
		return new self(
			$r->string('name'),
			$r->float('lat'),
			$r->float('lon'),
			array_map(PlaceLine::fromReader(...), $r->list('lines')),
			$r->has('years') ? $r->intList('years') : [],
			$r->bool('hypothesis', false),
		);
	}

	/**
	 * Whether the text names the place as a whole word ("Lomnice" in "* 1746 Lomnice", never in "Lomnicemi"), and not
	 * only as a part of the longer name of one of the other places ("Lhota" in "* 1746 Dolní Lhota").
	 *
	 * @param list<Place> $others
	 */
	public function isNamedIn(string $text, array $others = []): bool
	{
		if (!self::containsWord($text, $this->name)) {
			return false;
		}

		foreach ($others as $other) {
			if (
				mb_strlen($other->name) > mb_strlen($this->name)
				&& self::containsWord($other->name, $this->name)
				&& self::containsWord($text, $other->name)
			) {
				return false;
			}
		}

		return true;
	}

	private static function containsWord(string $text, string $word): bool
	{
		return preg_match('/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/u', $text) === 1;
	}
}
