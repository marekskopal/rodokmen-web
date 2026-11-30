<?php

declare(strict_types=1);

namespace Rodokmen\Site\Share;

/** Which stories a share link opens. */
enum ShareStory: string
{
	case None = 'none';
	/** The main story (data/pribeh.md of the skill). */
	case Main = 'main';
	/** The story of one line (Share::$storyLine). */
	case Line = 'line';
	/** Every story of the website. */
	case All = 'all';
}
