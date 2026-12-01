<?php

declare(strict_types=1);

namespace Rodokmen\Site\Search;

use JsonSerializable;
use Rodokmen\Site\Data\Repository;

/** One entry of the client-side search index (/data/hledani.json, read by app.js). */
final readonly class SearchItem implements JsonSerializable
{
	public const TypePerson = 'osoba';
	public const TypeRecord = 'zápis';
	public const TypeStory = 'příběh';
	public const TypePlace = 'místo';

	/** Register entries belong to no line: the colour of persons without a line. */
	public const RecordColor = Repository::DefaultLineColor;
	public const PlaceColor = '#6b8f71';

	public function __construct(
		/** One of the Type* constants, shown as the label of the hit. */
		public string $type,
		public string $name,
		/** Short line under the name (lifespan, date, lead). */
		public string $detail,
		/** Further text searched but not shown. */
		public string $text,
		public string $url,
		public string $color,
	) {
	}

	/**
	 * The compact keys app.js expects.
	 *
	 * @return array{t: string, n: string, d: string, x: string, u: string, c: string}
	 */
	public function jsonSerialize(): array
	{
		return ['t' => $this->type, 'n' => $this->name, 'd' => $this->detail, 'x' => $this->text, 'u' => $this->url, 'c' => $this->color];
	}
}
