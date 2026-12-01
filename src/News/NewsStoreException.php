<?php

declare(strict_types=1);

namespace Rodokmen\Site\News;

use RuntimeException;

/** The news history cannot be read or written (a broken file, a folder without permission). */
final class NewsStoreException extends RuntimeException
{
}
