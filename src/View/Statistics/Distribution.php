<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Statistics;

/** Spread of a set of ages for a box plot: the extremes, the quartiles and the median. */
final readonly class Distribution
{
	public function __construct(
		public string $label,
		public int $n,
		public float $min,
		public float $q1,
		public float $median,
		public float $q3,
		public float $max,
	) {
	}

	/**
	 * The distribution of the values, quartiles interpolated linearly between the sorted values; null for none.
	 *
	 * @param list<int> $values
	 */
	public static function of(string $label, array $values): ?self
	{
		if ($values === []) {
			return null;
		}

		sort($values);

		return new self(
			$label,
			count($values),
			(float) $values[0],
			self::quantile($values, .25),
			self::quantile($values, .5),
			self::quantile($values, .75),
			(float) $values[count($values) - 1],
		);
	}

	/** @param non-empty-list<int> $sorted */
	private static function quantile(array $sorted, float $q): float
	{
		$at = (count($sorted) - 1) * $q;
		$low = (int) floor($at);
		$high = (int) ceil($at);

		return $sorted[$low] + ($sorted[$high] - $sorted[$low]) * ($at - $low);
	}
}
