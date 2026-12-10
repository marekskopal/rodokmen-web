<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Statistics;

/** The most common given names of the ancestors born in one century. */
final readonly class NameCentury
{
	public function __construct(
		public string $label,
		/** @var list<Count> the most common first */
		public array $men,
		/** @var list<Count> the most common first */
		public array $women,
	) {
	}
}
