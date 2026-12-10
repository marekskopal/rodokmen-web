<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Share;

use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Rodokmen\Site\Config;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\SiteDataLoader;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\Kernel;
use Rodokmen\Site\Share\Share;
use Rodokmen\Site\Share\ShareAccess;
use Rodokmen\Site\Share\ShareScope;
use Rodokmen\Site\Share\ShareStore;
use Rodokmen\Site\Share\ShareStory;
use Rodokmen\Site\Share\ShareToken;
use Rodokmen\Site\Tests\Support\Fixture;
use Rodokmen\Site\View\SkillLinks;

/**
 * The whole application seen through a share link. Fixture: Antonín (* 2024) – Jan (1990 – ?) and Marie (1992 – ?)
 * – Jan's father Josef (1960 – 2020); the main story of the Nováks links Josef, a register entry, a family and a line.
 */
final class GuestPagesTest extends TestCase
{
	private const ShareId = '0123456789abcdef';

	private string $dir;

	private Config $config;

	private Kernel $kernel;

	protected function setUp(): void
	{
		$this->dir = Fixture::dataDir();
		$this->config = Fixture::config($this->dir);
		putenv('SITE_DATA_DIR=' . $this->dir);
		putenv('SITE_CACHE_DIR=' . $this->dir . '/cache');
		putenv('SITE_SHARE_DIR=' . $this->config->shareDir);
		$this->kernel = Kernel::create(dirname(__DIR__, 2));
	}

	protected function tearDown(): void
	{
		Fixture::removeDir((string) getenv('SITE_LOG_DIR'));
		putenv('SITE_DATA_DIR');
		putenv('SITE_CACHE_DIR');
		putenv('SITE_SHARE_DIR=' . sys_get_temp_dir() . '/rodokmen-test-shares-' . getmypid());
		Fixture::removeDir($this->dir);
		Fixture::removeDir($this->config->shareDir);
	}

	public function testOpeningTheLinkRemembersItAndCountsTheUse(): void
	{
		$this->share(ShareStory::Main, 'jan-novak-1990', expires: time() + 3600);

		$response = $this->get('/s/' . $this->token(), cookie: null);

		self::assertSame(302, $response->getStatusCode());
		self::assertSame('/pribeh/novakovi', $response->getHeaderLine('Location'));
		self::assertStringStartsWith(
			ShareAccess::CookieName . '=' . rawurlencode($this->token()) . ';',
			$response->getHeaderLine('Set-Cookie'),
		);
		self::assertStringContainsString('HttpOnly', $response->getHeaderLine('Set-Cookie'));
		self::assertSame(1, $this->stored()->uses);
	}

	public function testFamilyOpeningTheLinkIsNotCounted(): void
	{
		$this->share(ShareStory::None, 'jan-novak-1990');

		$response = $this->kernel->handle(Fixture::logIn($this->request('/s/' . $this->token(), null), $this->config));

		self::assertSame('/predci/jan-novak-1990', $response->getHeaderLine('Location'));
		self::assertSame('', $response->getHeaderLine('Set-Cookie'));
		self::assertSame(0, $this->stored()->uses);
	}

	public function testWrongLinks(): void
	{
		$this->share(ShareStory::Main);
		new ShareStore($this->config)->update(self::ShareId, static fn (Share $s): Share => $s->revoke(time()));

		$revoked = $this->get('/s/' . $this->token(), cookie: null);
		self::assertSame(410, $revoked->getStatusCode());
		self::assertStringContainsString('Tento odkaz už neplatí', (string) $revoked->getBody());

		$forged = $this->get('/s/' . self::ShareId . '.' . str_repeat('0', 32), cookie: null);
		self::assertSame(404, $forged->getStatusCode());
		self::assertSame('', $forged->getHeaderLine('Set-Cookie'), 'a mangled link keeps the cookie of a working one');
		self::assertStringStartsWith(ShareAccess::CookieName . '=;', $revoked->getHeaderLine('Set-Cookie'), 'an ended link is forgotten');

		for ($i = 0; $i < 5; $i++) {
			$this->get('/s/x' . $i, cookie: null);
		}
		$throttled = $this->get('/s/' . $this->token(), cookie: null);
		self::assertSame(429, $throttled->getStatusCode(), 'too many wrong links from the address');
		self::assertStringContainsString('Příliš mnoho neplatných odkazů', (string) $throttled->getBody());
	}

	public function testStoryLinksOnlyToSharedAncestors(): void
	{
		$this->share(ShareStory::Main, 'jan-novak-1990');

		$html = (string) $this->get('/pribeh/novakovi')->getBody();

		self::assertStringContainsString('<h1>Příběh Nováků</h1>', $html);
		self::assertStringContainsString('<a href="/predci/josef-novak-1960">Josef Novák</a>', $html);
		self::assertStringNotContainsString('/zapis/', $html, 'register entries are not shared');
		self::assertStringNotContainsString('href="/rod/', $html, 'nor the line pages');
		self::assertStringContainsString('celá rodina Josefa patří k rodu Nováků', $html, 'the texts of the links stay');
		self::assertStringContainsString('Sdílený pohled pro teta Jana', $html);
		self::assertStringContainsString('href="/prihlaseni?k=%2Fpribeh%2Fnovakovi"', $html, 'the login leads back to the page');
		self::assertStringContainsString('href="/predci/jan-novak-1990" class="">Předci</a>', $html, 'the menu');
		self::assertStringNotContainsString('href="/mapa"', $html);
		self::assertStringNotContainsString('/hledat', $html);
		self::assertStringNotContainsString('rodokmen.ged', $html);
		self::assertStringNotContainsString('/zajimavosti', $html);
	}

	public function testStoryWithoutAncestorsHasNoPersonLinks(): void
	{
		$this->share(ShareStory::Main);

		$html = (string) $this->get('/pribeh/novakovi')->getBody();

		self::assertStringNotContainsString('/predci/', $html);
		self::assertStringNotContainsString('/osoba/', $html);
		self::assertStringContainsString('Josef Novák přišel do Prahy', $html);
	}

	public function testAllStoriesHaveTheirList(): void
	{
		$this->share(ShareStory::All);

		$html = (string) $this->get('/pribehy')->getBody();

		self::assertStringContainsString('href="/pribeh/novakovi"', $html);
		self::assertStringContainsString('href="/pribeh/malovi"', $html);
		self::assertStringContainsString('href="/pribehy" class="active">Příběhy</a>', $html);
	}

	public function testExplorerStaysWithinTheLink(): void
	{
		$this->share(ShareStory::None, 'antonin-novak-2024', depth: 1);

		$html = (string) $this->get('/predci/antonin-novak-2024')->getBody();

		self::assertStringContainsString('href="/predci/jan-novak-1990"', $html);
		self::assertStringNotContainsString('Josef Novák', $html, 'beyond the depth of the link');
		self::assertStringNotContainsString('/osoba/', $html);
		self::assertStringNotContainsString('/strom/', $html);
		self::assertStringNotContainsString('/plakat', $html);
		self::assertStringContainsString('<div class="pcard pcard-focus', $html, 'the person itself is no link');

		$jan = (string) $this->get('/predci/jan-novak-1990')->getBody();
		self::assertStringContainsString('Další předky této osoby odkaz nesdílí.', $jan);
		self::assertStringNotContainsString('Josef Novák', $jan);
		self::assertStringContainsString('<div class="pcard', $jan);
		self::assertStringNotContainsString('dcera', $jan);
		self::assertStringContainsString('href="/predci/antonin-novak-2024"', $jan, 'the trail and the way back to the shared person');
	}

	public function testExplorerShowsNoDescendants(): void
	{
		$this->share(ShareStory::None, 'jan-novak-1990');

		$html = (string) $this->get('/predci/jan-novak-1990')->getBody();

		self::assertStringContainsString('Josef Novák', $html);
		self::assertStringNotContainsString('Antonín', $html, 'the child of the shared person');
		self::assertSame(404, $this->get('/predci/antonin-novak-2024')->getStatusCode());
	}

	public function testStatisticsAreNotForGuests(): void
	{
		$this->share(ShareStory::None, 'jan-novak-1990');

		$response = $this->get('/statistiky');

		self::assertNotSame(200, $response->getStatusCode());
		self::assertStringNotContainsString('Statistiky rodu', (string) $response->getBody());
		self::assertStringNotContainsString(
			'href="/statistiky"',
			(string) $this->get('/predci/jan-novak-1990')->getBody(),
			'not in the menu',
		);
	}

	public function testOldSlugOfASharedPersonWorks(): void
	{
		$this->share(ShareStory::None, 'jan-novak-1990');

		$html = (string) $this->get('/predci/stary-slug')->getBody();

		self::assertStringContainsString('Josef Novák', $html);
		self::assertSame('/predci/stary-slug', SkillLinks::forGuest('/osoba/stary-slug', $this->scope()));
	}

	public function testStoryLinksKeepTheirAnchor(): void
	{
		$this->share(ShareStory::Main, 'jan-novak-1990');

		self::assertSame('/pribeh/novakovi#kapitola', SkillLinks::forGuest('/pribeh/novakovi?x=1#kapitola', $this->scope()));
		self::assertNull(SkillLinks::forGuest('/rod/novakovi#kapitola', $this->scope()));
	}

	public function testPersonsWhoMayBeLivingShowOnlyTheirNames(): void
	{
		$this->share(ShareStory::None, 'jan-novak-1990');
		$hidden = (string) $this->get('/predci/jan-novak-1990')->getBody();

		self::assertStringNotContainsString('1990 – ?', $hidden);
		self::assertStringContainsString('1960 – 2020', $hidden, 'Josef died');

		Fixture::removeDir($this->config->shareDir);
		$this->share(ShareStory::None, 'jan-novak-1990', hideLiving: false);
		self::assertStringContainsString('1990 – ?', (string) $this->get('/predci/jan-novak-1990')->getBody());
	}

	private function share(ShareStory $story, ?string $root = null, ?int $depth = null, ?int $expires = null, bool $hideLiving = true): void
	{
		new ShareStore($this->config)->add(new Share(
			self::ShareId,
			'teta Jana',
			time(),
			$expires,
			$story,
			ancestorsRoot: $root,
			ancestorsDepth: $depth,
			hideLiving: $hideLiving,
		));
	}

	private function stored(): Share
	{
		return new ShareStore($this->config)->find(self::ShareId) ?? self::fail('the share is gone');
	}

	private function scope(): ShareScope
	{
		$repository = new Repository($this->config, new SiteDataLoader($this->config));

		return new ShareScope($this->stored(), $repository, new Stories($repository), (int) date('Y'));
	}

	private function token(): string
	{
		return new ShareToken($this->config)->create(self::ShareId);
	}

	private function get(string $path, ?string $cookie = ''): ResponseInterface
	{
		return $this->kernel->handle($this->request($path, $cookie === '' ? $this->token() : $cookie));
	}

	private function request(string $path, ?string $cookie): ServerRequest
	{
		$request = new ServerRequest(['REMOTE_ADDR' => '127.0.0.1'], [], 'http://localhost' . $path, 'GET');

		return $cookie !== null ? $request->withCookieParams([ShareAccess::CookieName => $cookie]) : $request;
	}
}
