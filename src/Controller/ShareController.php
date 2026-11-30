<?php

declare(strict_types=1);

namespace Rodokmen\Site\Controller;

use Laminas\Diactoros\Response\RedirectResponse;
use MarekSkopal\Router\Attribute\RouteGet;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Rodokmen\Site\Auth\Auth;
use Rodokmen\Site\Auth\LoginThrottle;
use Rodokmen\Site\Auth\ThrottleScope;
use Rodokmen\Site\Share\Share;
use Rodokmen\Site\Share\ShareAccess;
use Rodokmen\Site\Share\ShareStore;
use Rodokmen\Site\Share\ShareStoreException;
use Rodokmen\Site\Share\ShareToken;
use Rodokmen\Site\View\View;

/**
 * Opening a share link: /s/<token> remembers the link in a cookie and leads to its first page.
 */
final readonly class ShareController
{
	public function __construct(
		private ShareAccess $access,
		private ShareToken $tokens,
		private ShareStore $store,
		private Auth $auth,
		private LoginThrottle $throttle,
		private View $view,
		private LoggerInterface $logger,
	) {
	}

	/** @param array<string, string> $args */
	#[RouteGet('/s/{token}')]
	public function open(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$token = $args['token'];
		$now = time();
		$wait = $this->throttle->retryAfter($request, ThrottleScope::Share);
		if ($wait > 0) {
			return $this->invalid($request, 429)->withHeader('Retry-After', (string) $wait);
		}

		if ($this->tokens->verify($token) === null) {
			// A wrong signature is a guess (or a mangled link); a revoked or expired link is not.
			$this->throttle->registerFailure($request, ThrottleScope::Share);
			$this->logger->warning('Share link: invalid token', ['ip' => $this->throttle->clientIp($request)]);

			return $this->invalid($request, 404);
		}

		$scope = $this->access->scope($token, $now);
		$start = $scope?->startUrl();
		if ($scope === null || $start === null) {
			return $this->invalid($request, 410);
		}

		// The family sees the page as it is; only guests are counted and get the cookie.
		if ($this->auth->isLoggedIn($request)) {
			return new RedirectResponse($start);
		}

		$this->countUse($scope->share, $now);

		return (new RedirectResponse($start))
			->withAddedHeader('Set-Cookie', $this->access->cookie($request, $token, $now));
	}

	/** The statistics of the link must not keep the guest out when the folder cannot be written. */
	private function countUse(Share $share, int $now): void
	{
		try {
			$this->store->update($share->id, static fn (Share $stored): Share => $stored->used($now), $now);
		} catch (ShareStoreException $e) {
			$this->logger->error('Share link: cannot count its use: ' . $e->getMessage(), ['exception' => $e]);
		}
	}

	/**
	 * A wrong or throttled link leaves the cookie alone: a mangled copy of a link must not take away a working one.
	 * An ended link is forgotten (410), as AuthMiddleware does.
	 */
	private function invalid(ServerRequestInterface $request, int $status): ResponseInterface
	{
		$response = $this->view->page(
			'share-invalid',
			['title' => 'Odkaz už neplatí', 'bare' => true, 'throttled' => $status === 429],
			$status,
		);

		return $status === 410 ? $response->withAddedHeader('Set-Cookie', $this->access->clearCookie($request)) : $response;
	}
}
