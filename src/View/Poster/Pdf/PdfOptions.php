<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster\Pdf;

use Rodokmen\Site\View\Poster\PosterTrim;

/** How the poster's PDF is made: ?barvy=cmyk|rgb, ?spadavka=1 (bleed), ?znacky=1 (crop marks). */
final readonly class PdfOptions
{
	public function __construct(public PdfColor $color = PdfColor::Cmyk, public bool $bleed = false, public bool $marks = false)
	{
	}

	/**
	 * @param array<mixed> $query
	 * @param PdfColor $color without ?barvy= (or with an unknown one): RGB where the server cannot make CMYK
	 */
	public static function fromQuery(array $query, PdfColor $color = PdfColor::Cmyk): self
	{
		$value = static fn (string $key): string => is_string($query[$key] ?? null) ? $query[$key] : '';

		return new self(
			PdfColor::tryFrom($value('barvy')) ?? $color,
			$value('spadavka') === '1',
			$value('znacky') === '1',
		);
	}

	public function trim(): PosterTrim
	{
		return new PosterTrim($this->bleed, $this->marks);
	}

	/** End of the file name, e.g. "-cmyk-spadavka". */
	public function fileSuffix(): string
	{
		return '-' . $this->color->value . ($this->bleed ? '-spadavka' : '') . ($this->marks ? '-znacky' : '');
	}
}
