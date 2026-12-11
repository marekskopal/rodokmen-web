<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

/** A round anniversary (50, 100, 150 … years) of a life event of an ancestor. */
final readonly class Anniversary
{
	public function __construct(public LifeEvent $event, /** Years since the event. */ public int $years,)
	{
	}
}
