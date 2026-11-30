<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Http;

use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Rodokmen\Site\Auth\Auth;
use Rodokmen\Site\Config;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\SiteDataLoader;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\Http\AuthMiddleware;
use Rodokmen\Site\Image\Thumbnails;
use Rodokmen\Site\Image\WebpResizer;
use Rodokmen\Site\Share\Guest;
use Rodokmen\Site\Share\Share;
use Rodokmen\Site\Share\ShareAccess;
use Rodokmen\Site\Share\ShareStore;
use Rodokmen\Site\Share\ShareStory;
use Rodokmen\Site\Share\ShareToken;
use Rodokmen\Site\Tests\Support\Fixture;
use Rodokmen\Site\View\View;

final class AuthMiddlewareTest extends TestCase
{
	private const ShareId = '0123456789abcdef';

	private string $dir;

	private Config $config;

	private Auth $auth;

	private Guest $guest;

	private ShareStore $store;

	private AuthMiddleware $middleware;

	private RequestHandlerInterface $handler;

	protected function setUp(): void
	{
		$this->dir = Fixture::dataDir();
		$this->config = Fixture::config($this->dir);
		$this->auth = Fixture::auth($this->config);
		$this->guest = new Guest();
		$this->store = new ShareStore($this->config);
		$repository = new Repository($this->config, new SiteDataLoader($this->config));
		$stories = new Stories($repository);
		$this->middleware = new AuthMiddleware(
			$this->auth,
			new ShareAccess(new ShareToken($this->config), $this->store, $repository, $stories, $this->auth),
			$this->guest,
			new View($this->config, $repository, $stories, new Thumbnails($this->config, new WebpResizer()), $this->guest),
		);
		$this->handler = new class implements RequestHandlerInterface {
			public function handle(ServerRequestInterface $request): ResponseInterface
			{
				return new TextResponse('page');
			}
		};
	}

	protected function tearDown(): void
	{
		Fixture::removeDir($this->dir);
		Fixture::removeDir($this->config->shareDir);
	}

	public function testAnonymousVisitorIsSentToLogin(): void
	{
		$response = $this->middleware->process(new ServerRequest([], [], '/osoba/jan?x=1'), $this->handler);

		self::assertSame(302, $response->getStatusCode());
		self::assertSame('/prihlaseni?k=' . rawurlencode('/osoba/jan?x=1'), $response->getHeaderLine('Location'));
	}

	public function testPublicPages(): void
	{
		foreach (['/prihlaseni', '/health', '/s/whatever', '/api/sync/manifest'] as $path) {
			self::assertSame(
				'page',
				(string) $this->middleware->process(new ServerRequest([], [], $path), $this->handler)->getBody(),
				$path,
			);
		}
	}

	public function testLoggedInVisitorPasses(): void
	{
		$request = Fixture::logIn(new ServerRequest([], [], '/osoba/jan'), $this->config)
			->withCookieParams([Auth::CookieName => self::loginToken($this->auth), ShareAccess::CookieName => $this->token()]);
		$this->addShare(ShareStory::Main);

		self::assertSame('page', (string) $this->middleware->process($request, $this->handler)->getBody());
		self::assertNull($this->guest->scope(), 'the family is no guest, whatever link it opened');
	}

	public function testGuestOpensThePagesOfTheLink(): void
	{
		$this->addShare(ShareStory::Main, 'jan-novak-1990');

		$response = $this->middleware->process($this->guestRequest('/predci/josef-novak-1960'), $this->handler);

		self::assertSame('page', (string) $response->getBody());
		self::assertSame(self::ShareId, $this->guest->scope()?->share->id);
	}

	public function testGuestIsSentToTheStartOfTheLink(): void
	{
		$this->addShare(ShareStory::None, 'jan-novak-1990');

		foreach (['/', '/predci', '/predci/', '/pribeh'] as $path) {
			$response = $this->middleware->process($this->guestRequest($path), $this->handler);

			self::assertSame(302, $response->getStatusCode(), $path);
			self::assertSame('/predci/jan-novak-1990', $response->getHeaderLine('Location'), $path);
		}
	}

	public function testOtherPagesAreNotShared(): void
	{
		$this->addShare(ShareStory::Main, 'jan-novak-1990');

		foreach (['/osoba/jan-novak-1990', '/predci/antonin-novak-2024', '/mapa', '/obrazek/nahled/foto_josef.jpg', '/data/hledani.json', '/sdileni'] as $path) {
			$response = $this->middleware->process($this->guestRequest($path), $this->handler);

			self::assertSame(404, $response->getStatusCode(), $path);
			self::assertStringContainsString('Tahle stránka není sdílená', (string) $response->getBody(), $path);
			self::assertStringContainsString('href="/pribeh/novakovi"', (string) $response->getBody(), 'back to the start of the link');
		}
	}

	public function testEndedLinkIsRefusedAndForgotten(): void
	{
		$this->store->add(new Share(self::ShareId, '', 1, time() - 10, ShareStory::Main));

		$response = $this->middleware->process($this->guestRequest('/pribeh/novakovi'), $this->handler);

		self::assertSame(410, $response->getStatusCode());
		self::assertStringContainsString('Tento odkaz už neplatí', (string) $response->getBody());
		self::assertStringContainsString(
			'href="/prihlaseni?k=%2Fpribeh%2Fnovakovi"',
			(string) $response->getBody(),
			'a relative logs in and gets back',
		);
		self::assertStringStartsWith(ShareAccess::CookieName . '=;', $response->getHeaderLine('Set-Cookie'));
		self::assertNull($this->guest->scope());
	}

	public function testForgedCookieIsRefused(): void
	{
		$this->addShare(ShareStory::Main);
		$request = new ServerRequest([], [], '/pribeh/novakovi')->withCookieParams(
			[ShareAccess::CookieName => self::ShareId . '.' . str_repeat('0', 32)],
		);

		self::assertSame(410, $this->middleware->process($request, $this->handler)->getStatusCode());
	}

	private function addShare(ShareStory $story, ?string $root = null): void
	{
		$this->store->add(new Share(self::ShareId, 'teta Jana', 1, null, $story, ancestorsRoot: $root));
	}

	private function token(): string
	{
		return new ShareToken($this->config)->create(self::ShareId);
	}

	private function guestRequest(string $path): ServerRequestInterface
	{
		return new ServerRequest([], [], $path)->withCookieParams([ShareAccess::CookieName => $this->token()]);
	}

	private static function loginToken(Auth $auth): string
	{
		self::assertSame(1, preg_match('/^rk_auth=([^;]+);/', $auth->loginCookie(new ServerRequest()), $m));

		return rawurldecode($m[1]);
	}
}
