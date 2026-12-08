<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster\Pdf;

use RuntimeException;

/** The poster's PDF could not be made (a program failed or is missing). */
final class PdfException extends RuntimeException
{
}
