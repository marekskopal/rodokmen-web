<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

/** The anniversaries the home page shows: those of one month, and those of its year known only by the year. */
final readonly class AnniversaryMonth
{
	private const Months = ['leden', 'únor', 'březen', 'duben', 'květen', 'červen', 'červenec', 'srpen', 'září', 'říjen', 'listopad', 'prosinec'];

	public function __construct(
		public int $year,
		public int $month,
		/** Whether it is the current month (otherwise the nearest later one with anniversaries). */
		public bool $current,
		/** @var list<Anniversary> by day, the events without a known day last */
		public array $anniversaries,
		/** @var list<Anniversary> events known only by the year, round in $year */
		public array $yearOnly,
	) {
	}

	/** "prosinec 2026". */
	public function name(): string
	{
		return self::Months[$this->month - 1] . ' ' . $this->year;
	}
}
