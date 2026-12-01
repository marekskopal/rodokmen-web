<?php

declare(strict_types=1);

namespace Rodokmen\Site\Http;

use Psr\Http\Message\ServerRequestInterface;

/** Conditional GET: whether the browser already has the current version of a response. */
final readonly class ETag
{
	/**
	 * Weak comparison of If-None-Match (RFC 9110, 13.1.2): the header may list several tags, and a proxy that compresses
	 * the response (nginx gzip) turns "x" into W/"x", which the browser then sends back.
	 */
	public static function matches(ServerRequestInterface $request, string $etag): bool
	{
		$header = trim($request->getHeaderLine('If-None-Match'));
		if ($header === '*') {
			return true;
		}

		preg_match_all('/(?:W\/)?("[^"]*")/', $header, $matches);

		return in_array(str_starts_with($etag, 'W/') ? substr($etag, 2) : $etag, $matches[1], true);
	}
}
