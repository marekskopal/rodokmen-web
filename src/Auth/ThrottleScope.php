<?php

declare(strict_types=1);

namespace Rodokmen\Site\Auth;

/** What LoginThrottle counts failures for; every scope has its own counters. */
enum ThrottleScope: string
{
	case Login = 'login';
	case Sync = 'sync';
	/** Opening a share link with a wrong signature. */
	case Share = 'share';
}
