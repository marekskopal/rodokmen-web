<?php

declare(strict_types=1);

namespace Rodokmen\Site\Share;

use Psr\Http\Message\ServerRequestInterface;
use Rodokmen\Site\Auth\Auth;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\Stories;

/**
 * A guest's way in: the link /s/<token> stores the token in the cookie rk_share, and every later request is
 * checked against the stored link again, so expiry and revocation apply at once. One browser holds one link: a
 * newly opened link replaces the cookie.
 */
final readonly class ShareAccess
{
	public const CookieName = 'rk_share';

	/**
	 * How long the cookie lasts. Not the expiry of the link: that is checked on every request, and a link extended
	 * later keeps working without being opened again.
	 */
	private const CookieDays = 365;

	public function __construct(
		private ShareToken $tokens,
		private ShareStore $store,
		private Repository $repository,
		private Stories $stories,
		private Auth $auth,
	) {
	}

	/** The scope of a working link with the token; null for a wrong, revoked or expired one. */
	public function scope(string $token, int $now): ?ShareScope
	{
		$id = $this->tokens->verify($token);
		$share = $id !== null ? $this->store->find($id) : null;

		return $share !== null && $share->isActive($now)
			? new ShareScope($share, $this->repository, $this->stories, (int) date('Y', $now))
			: null;
	}

	public function hasCookie(ServerRequestInterface $request): bool
	{
		return $this->cookieToken($request) !== null;
	}

	/** The scope of the link in the cookie, null when there is none or it no longer works. */
	public function fromCookie(ServerRequestInterface $request, int $now): ?ShareScope
	{
		$token = $this->cookieToken($request);

		return $token !== null ? $this->scope($token, $now) : null;
	}

	/** Set-Cookie header value remembering the link. */
	public function cookie(ServerRequestInterface $request, string $token, int $now): string
	{
		return $this->auth->cookieHeader(self::CookieName, $token, $now + self::CookieDays * 86400, $request);
	}

	public function clearCookie(ServerRequestInterface $request): string
	{
		return $this->auth->cookieHeader(self::CookieName, '', 1, $request);
	}

	private function cookieToken(ServerRequestInterface $request): ?string
	{
		$token = $request->getCookieParams()[self::CookieName] ?? null;

		return is_string($token) && $token !== '' ? $token : null;
	}
}
