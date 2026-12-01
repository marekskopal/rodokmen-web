<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

/**
 * Short lifespan for the fan chart: "1746 – 1801" → "1746–1801", "? – před 1785" → "† před 1785",
 * "? – po 1849" → "žil 1849", "* 1931" → "* 1931", "1774 – ?" → "1774–?".
 *
 * With $blanks (posters to be filled in by hand) an unknown year is Blank, an empty space as wide as four digits,
 * instead of "?" or nothing; written as ____ here: "1774 – ?" → "1774–____", "? – 1682" → "____–1682",
 * "? – po 1849" → "____–po 1849". Without any year ("? – ?", "") it stays empty, and the dates of a living person
 * ("* 1931") stay as they are.
 */
final readonly class FanYears
{
	/** Room for a year written by hand: four figure spaces, as wide as four digits and never collapsed in SVG. */
	public const Blank = "\u{2007}\u{2007}\u{2007}\u{2007}";

	private const Dash = '–';

	public function format(string $y, bool $blanks = false): string
	{
		// A hyphen between spaces stands for the dash too ("1774 - ?"), as in LivingGuard.
		$y = trim(str_replace(' - ', ' ' . self::Dash . ' ', $y));
		if (preg_match_all('/\d{4}/', $y, $m) === 0) {
			// Nothing known stays empty: a person without any date needs no room for one.
			return '';
		}

		$years = $m[0];
		$dash = strpos($y, self::Dash);
		$head = $dash === false ? $y : substr($y, 0, $dash);
		$tail = $dash === false ? '' : substr($y, $dash + strlen(self::Dash));
		$last = $years[count($years) - 1];

		if ($this->birthUnknown($y, $head, $dash !== false)) {
			return $this->withoutBirth($y, $tail, $last, $blanks);
		}
		if (str_starts_with($y, '*')) {
			return '* ' . $years[0];
		}

		$unknown = $blanks ? self::Blank : '?';
		$approx = preg_match('/^(asi|≈)/u', $y) === 1 ? '≈' : '';
		if (count($years) === 1) {
			return $approx . $years[0] . ($dash !== false ? self::Dash . $unknown : '');
		}

		return $approx . $years[0] . self::Dash . $this->death($tail, $last, $unknown);
	}

	private function birthUnknown(string $y, string $head, bool $hasDash): bool
	{
		return str_starts_with($y, '?')
			|| str_starts_with($y, '†')
			|| ($hasDash && preg_match('/\d/', $head) !== 1)
			|| preg_match('/^po\b/u', $y) === 1;
	}

	private function deathOnly(string $y, string $tail, string $last): string
	{
		if (preg_match('/\bpo\b/u', $tail !== '' ? $tail : $y) === 1) {
			return 'žil ' . $last;
		}

		return '† ' . (str_contains($y, 'před') ? 'před ' : '') . $last;
	}

	/** "† 1682", "† před 1785", "žil 1849"; with blanks "____–1682", "____–před 1785", "____–po 1849" (____ is Blank). */
	private function withoutBirth(string $y, string $tail, string $last, bool $blanks): string
	{
		return $blanks
			? self::Blank . self::Dash . $this->bounded($tail !== '' ? $tail : $y, $last)
			: $this->deathOnly($y, $tail, $last);
	}

	/** The death of a person whose birth is unknown, with its bound kept: "před 1785", "po 1849", "≈1700", "1682". */
	private function bounded(string $death, string $last): string
	{
		return match (true) {
			str_contains($death, 'před') => 'před ',
			preg_match('/\bpo\b/u', $death) === 1 => 'po ',
			preg_match('/(asi|≈)/u', $death) === 1 => '≈',
			default => '',
		} . $last;
	}

	private function death(string $tail, string $last, string $unknown): string
	{
		if (str_contains($tail, 'před')) {
			return $unknown;
		}

		return (preg_match('/\bpo\b/u', $tail) === 1 ? 'po ' : '')
			. (preg_match('/(asi|≈)/u', $tail) === 1 ? '≈' : '')
			. $last;
	}
}
