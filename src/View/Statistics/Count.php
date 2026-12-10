<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Statistics;

/** How many times something occurs (a name, a trade, a number of children). */
final readonly class Count
{
	public function __construct(public string $label, public int $n,)
	{
	}
}
