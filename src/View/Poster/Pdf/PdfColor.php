<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster\Pdf;

/** Colours of the poster's PDF: CMYK for a print shop (PDF/X-4), or RGB as on the screen. */
enum PdfColor: string
{
	case Cmyk = 'cmyk';
	case Rgb = 'rgb';

	public function label(): string
	{
		return match ($this) {
			self::Cmyk => 'CMYK pro tiskárnu (PDF/X-4)',
			self::Rgb => 'RGB pro obrazovku a domácí tisk',
		};
	}
}
