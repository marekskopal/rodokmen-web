<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster;

/** How the poster writes the ancestors' names and years (PosterOptions::labels()). */
final readonly class LabelOptions
{
	public function __construct(
		/** Unknown years as room to write them in by hand instead of "?" (FanYears::format()). */
		public bool $blanks = false,
		/** Names without the marks of an uncertain reading ("Jan Novák (?)" → "Jan Novák"). */
		public bool $hideUncertain = false,
	) {
	}

	/** The name as the poster writes it. */
	public function name(string $name): string
	{
		return $this->hideUncertain
			? trim((string) preg_replace(['/(?<=\p{L})\(\?\)(?=\p{L})/u', '/\s*\(\?\)/u', '/\s{2,}/u'], [' ', '', ' '], $name))
			: $name;
	}
}
