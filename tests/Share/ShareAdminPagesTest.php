<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Share;

use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Rodokmen\Site\Config;
use Rodokmen\Site\Kernel;
use Rodokmen\Site\Share\Share;
use Rodokmen\Site\Share\ShareStore;
use Rodokmen\Site\Share\ShareStory;
use Rodokmen\Site\Share\ShareToken;
use Rodokmen\Site\Tests\Support\Fixture;
use const PHP_URL_QUERY;

/** The family's pages of the share links, through the whole application. */
final class ShareAdminPagesTest extends TestCase
{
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
		putenv('SITE_TRUSTED_PROXIES');
		Fixture::removeDir($this->dir);
		Fixture::removeDir($this->config->shareDir);
	}

	public function testShareButtons(): void
	{
		self::assertStringContainsString('href="/sdileni/novy?pribeh=hlavni"', (string) $this->get('/pribeh/novakovi')->getBody());
		self::assertStringContainsString('href="/sdileni/novy?pribeh=rod%3Amalovi"', (string) $this->get('/pribeh/malovi')->getBody());
		self::assertStringContainsString(
			'href="/sdileni/novy?predci=jan-novak-1990"',
			(string) $this->get('/predci/jan-novak-1990')->getBody(),
		);
		self::assertStringContainsString('href="/sdileni">Sdílené odkazy</a>', (string) $this->get('/')->getBody());
	}

	public function testPrefilledForm(): void
	{
		$html = (string) $this->get('/sdileni/novy?pribeh=rod:malovi&predci=jan-novak-1990')->getBody();

		self::assertStringContainsString('<option value="rod:malovi" selected>Příběh Malých</option>', $html);
		self::assertStringContainsString('<option value="jan-novak-1990" selected>Jan Novák (1990 – ?)</option>', $html);
		self::assertStringContainsString('name="skryt" value="1" checked', $html);
		self::assertStringContainsString('<option value="3" >3 generace</option>', $html);
	}

	public function testCreateListAndOpen(): void
	{
		self::assertStringContainsString('Zatím žádné odkazy', (string) $this->get('/sdileni')->getBody());

		$response = $this->post(
			'/sdileni',
			['popis' => 'teta Jana', 'pribeh' => 'hlavni', 'predci' => 'jan-novak-1990', 'hloubka' => '', 'skryt' => '1', 'platnost' => '30'],
		);

		self::assertSame(303, $response->getStatusCode());
		$shares = new ShareStore($this->config)->all();
		self::assertCount(1, $shares);
		$id = $shares[0]->id;
		self::assertSame('/sdileni?novy=' . $id . '#odkaz-' . $id, $response->getHeaderLine('Location'));

		$html = (string) $this->get('/sdileni?novy=' . $id)->getBody();
		self::assertStringContainsString('class="share-item  share-new"', $html);
		self::assertStringContainsString('teta Jana', $html);
		self::assertStringContainsString('Příběh Nováků · předci: Jan Novák, bez údajů žijících', $html);
		self::assertStringContainsString('value="http://localhost/s/' . new ShareToken($this->config)->create($id) . '"', $html);
		self::assertStringContainsString('platí do ' . date('j. n. Y', time() + 30 * 86400), $html);
		self::assertStringContainsString('<option value="30" selected>30 dní</option>', $html, 'extending keeps the default validity');
	}

	public function testDepthInTheList(): void
	{
		$this->post('/sdileni', ['predci' => 'jan-novak-1990', 'hloubka' => '3', 'platnost' => '30']);

		self::assertStringContainsString('předci: Jan Novák (3 generace)', (string) $this->get('/sdileni')->getBody());
	}

	public function testLinkBehindAProxy(): void
	{
		new ShareStore($this->config)->add(new Share('0123456789abcdef', '', time(), null, ShareStory::Main));
		putenv('SITE_TRUSTED_PROXIES=127.0.0.1');
		$this->kernel = Kernel::create(dirname(__DIR__, 2));

		$request = Fixture::logIn(
			new ServerRequest(['REMOTE_ADDR' => '127.0.0.1'], [], 'http://127.0.0.1:8080/sdileni', 'GET')
				->withHeader('X-Forwarded-Host', 'rodokmen.example')
				->withHeader('X-Forwarded-Proto', 'https'),
			$this->config,
		);
		$html = (string) $this->kernel->handle($request)->getBody();

		self::assertStringContainsString(
			'value="https://rodokmen.example/s/' . new ShareToken($this->config)->create('0123456789abcdef') . '"',
			$html,
		);
	}

	public function testInvalidFormShowsTheErrors(): void
	{
		$response = $this->post('/sdileni', ['popis' => 'nic', 'platnost' => '7']);

		self::assertSame(422, $response->getStatusCode());
		self::assertStringContainsString('Vyberte příběh nebo předky, které chcete sdílet.', (string) $response->getBody());
		self::assertStringContainsString('value="nic"', (string) $response->getBody(), 'the form keeps what was filled in');
		self::assertSame([], new ShareStore($this->config)->all());
	}

	public function testExtendAndRevoke(): void
	{
		$store = new ShareStore($this->config);
		$store->add(new Share('0123456789abcdef', '', time(), time() + 3600, ShareStory::Main));

		$extended = $this->post('/sdileni/0123456789abcdef/prodlouzit', ['platnost' => '0']);
		self::assertSame(303, $extended->getStatusCode());
		self::assertNull($store->find('0123456789abcdef')?->expires);

		self::assertSame(422, $this->post('/sdileni/0123456789abcdef/prodlouzit', ['platnost' => 'x'])->getStatusCode());

		$revoked = $this->post('/sdileni/0123456789abcdef/zrusit', []);
		self::assertSame(303, $revoked->getStatusCode());
		self::assertNotNull($store->find('0123456789abcdef')?->revoked);
		self::assertStringContainsString('zrušen ' . date('j. n. Y'), (string) $this->get('/sdileni')->getBody());

		$this->post('/sdileni/0123456789abcdef/prodlouzit', ['platnost' => '7']);
		$after = new ShareStore($this->config)->find('0123456789abcdef');
		self::assertNotNull($after);
		self::assertNotNull($after->revoked, 'a revoked link is not revived');
		self::assertNull($after->expires);
	}

	public function testAnExpiredLinkCanBeExtended(): void
	{
		$store = new ShareStore($this->config);
		$store->add(new Share('0123456789abcdef', '', time() - 7200, time() - 3600, ShareStory::Main));

		$html = (string) $this->get('/sdileni')->getBody();
		self::assertStringContainsString('action="/sdileni/0123456789abcdef/prodlouzit"', $html);
		self::assertStringNotContainsString('data-copy-source', $html, 'no link to copy while it does not work');

		$this->post('/sdileni/0123456789abcdef/prodlouzit', ['platnost' => '7']);
		self::assertTrue($store->find('0123456789abcdef')?->isActive(time()));
	}

	public function testUnknownLinkAndForeignForms(): void
	{
		self::assertSame(404, $this->post('/sdileni/fedcba9876543210/zrusit', [])->getStatusCode());

		$foreign = $this->post('/sdileni', ['pribeh' => 'hlavni', 'platnost' => '7'], ['Sec-Fetch-Site' => 'cross-site']);
		self::assertSame(404, $foreign->getStatusCode());
		$sibling = $this->post('/sdileni', ['pribeh' => 'hlavni', 'platnost' => '7'], ['Sec-Fetch-Site' => 'same-site']);
		self::assertSame(404, $sibling->getStatusCode(), 'a sibling subdomain gets the Lax cookie too');
		self::assertSame([], new ShareStore($this->config)->all());
	}

	public function testOnlyForTheFamily(): void
	{
		$response = $this->kernel->handle(new ServerRequest(['REMOTE_ADDR' => '127.0.0.1'], [], 'http://localhost/sdileni', 'GET'));

		self::assertSame(302, $response->getStatusCode());
		self::assertStringStartsWith('/prihlaseni', $response->getHeaderLine('Location'));
	}

	private function get(string $uri): ResponseInterface
	{
		return $this->kernel->handle($this->request('GET', $uri));
	}

	/**
	 * @param array<string, string> $body
	 * @param array<string, string> $headers
	 */
	private function post(string $uri, array $body, array $headers = []): ResponseInterface
	{
		$request = $this->request('POST', $uri)->withParsedBody($body);
		foreach ($headers as $name => $value) {
			$request = $request->withHeader($name, $value);
		}

		return $this->kernel->handle($request);
	}

	private function request(string $method, string $uri): ServerRequestInterface
	{
		parse_str((string) parse_url($uri, PHP_URL_QUERY), $query);

		return Fixture::logIn(
			new ServerRequest(['REMOTE_ADDR' => '127.0.0.1'], [], 'http://localhost' . $uri, $method)->withQueryParams($query),
			$this->config,
		);
	}
}
