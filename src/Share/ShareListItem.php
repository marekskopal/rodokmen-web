<?php

declare(strict_types=1);

namespace Rodokmen\Site\Share;

/** One row of the list of share links (/sdileni). */
final readonly class ShareListItem
{
	public function __construct(
		public Share $share,
		/** The whole link to send, e.g. https://rodokmen.example/s/<token>. */
		public string $url,
		/** What the link opens, e.g. "Příběh Nováků · předci: Jan Novák (3 generace)". */
		public string $contents,
		public bool $active,
	) {
	}
}
