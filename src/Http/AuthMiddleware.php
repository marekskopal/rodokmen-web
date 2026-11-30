<?php

declare(strict_types=1);

namespace Rodokmen\Site\Http;

use Laminas\Diactoros\Response\RedirectResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Rodokmen\Site\Auth\Auth;
use Rodokmen\Site\Share\Guest;
use Rodokmen\Site\Share\ShareAccess;
use Rodokmen\Site\View\View;

/**
 * Every page except the login form, the health check and the opening of a share link (/s/<token>) requires a valid
 * login cookie. The sync API (/api/) has its own token. A guest with a working share link (ShareAccess) may open the
 * pages of the link; anything else of the website stays hidden from them.
 */
final readonly class AuthMiddleware implements MiddlewareInterface
{
	private const PublicPaths = ['/prihlaseni', '/health'];

	private const PublicPrefixes = ['/api/', '/s/'];

	/** Pages a guest is sent from to the start of the link: they would show the family's own start. */
	private const GuestStartPaths = ['/', '/predci', '/pribeh'];

	public function __construct(private Auth $auth, private ShareAccess $shares, private Guest $guest, private View $view)
	{
	}

	public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
	{
		$this->guest->enter(null);
		$path = $request->getUri()->getPath();
		if (in_array($path, self::PublicPaths, true) || self::hasPublicPrefix($path) || $this->auth->isLoggedIn($request)) {
			return $handler->handle($request);
		}

		if ($this->shares->hasCookie($request)) {
			return $this->guestPage($request, $handler, $path);
		}

		return new RedirectResponse(self::loginUrl($request));
	}

	/** The login form that leads back to the requested page (also from the pages of a guest). */
	public static function loginUrl(ServerRequestInterface $request): string
	{
		$uri = $request->getUri();

		return '/prihlaseni?k=' . rawurlencode($uri->getPath() . ($uri->getQuery() !== '' ? '?' . $uri->getQuery() : ''));
	}

	private function guestPage(ServerRequestInterface $request, RequestHandlerInterface $handler, string $path): ResponseInterface
	{
		$scope = $this->shares->fromCookie($request, time());
		$start = $scope?->startUrl();
		if ($scope === null || $start === null) {
			return $this->view->page(
				'share-invalid',
				['title' => 'Odkaz už neplatí', 'bare' => true, 'login' => self::loginUrl($request)],
				410,
			)
				->withAddedHeader('Set-Cookie', $this->shares->clearCookie($request));
		}

		$this->guest->enter($scope, self::loginUrl($request));
		if ($scope->allowsPath($path)) {
			return $handler->handle($request);
		}

		if (in_array($path === '/' ? $path : rtrim($path, '/'), self::GuestStartPaths, true)) {
			return new RedirectResponse($start);
		}

		return $this->view->page('error', [
			'title' => 'Tahle stránka není sdílená',
			'message' => 'Odkaz, který jste dostali, otevírá jen část rodokmenu. Celý web je jen pro přihlášené členy rodiny.',
			'back' => $start,
		], 404);
	}

	private static function hasPublicPrefix(string $path): bool
	{
		foreach (self::PublicPrefixes as $prefix) {
			if (str_starts_with($path, $prefix)) {
				return true;
			}
		}

		return false;
	}
}
