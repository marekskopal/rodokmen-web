<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Statistics;

/** Ages of men and of women born in one century, side by side. */
final readonly class SexDistributions
{
	public function __construct(public string $label, public ?Distribution $men, public ?Distribution $women,)
	{
	}
}
