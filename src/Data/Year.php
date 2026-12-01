<?php

declare(strict_types=1);

namespace Rodokmen\Site\Data;

/**
 * Years in the dates of the exported data ("23. 4. 1746", "asi 1700", "1746 – 1801", "3/1867"): four digits from 1000
 * to 2099, never part of a longer number. Not only the span of the registers: a lifespan taken from somebody else's
 * tree may begin earlier ("1490 – 1550").
 */
final class Year
{
	/** One year, without a capturing group, for use inside other patterns. */
	public const Pattern = '(?<!\d)(?:1\d{3}|20\d\d)(?!\d)';

	/** The first year in the text, or null. */
	public static function first(string $text): ?int
	{
		return preg_match('/' . self::Pattern . '/', $text, $m) === 1 ? (int) $m[0] : null;
	}

	/**
	 * All years in the text, in their order.
	 *
	 * @return list<int>
	 */
	public static function all(string $text): array
	{
		preg_match_all('/' . self::Pattern . '/', $text, $m);

		return array_map(intval(...), $m[0]);
	}
}
