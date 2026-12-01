<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\News;

use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Rodokmen\Site\Config;
use Rodokmen\Site\Kernel;
use Rodokmen\Site\News\News;
use Rodokmen\Site\Tests\Support\Fixture;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_UNICODE;

/** The news on the home page and /novinky, through the whole application, as the data change. */
final class NewsPagesTest extends TestCase
{
	private string $dir;

	private Config $config;

	protected function setUp(): void
	{
		$this->dir = Fixture::dataDir(self::olderData());
		$this->config = Fixture::config($this->dir);
		putenv('SITE_DATA_DIR=' . $this->dir);
		putenv('SITE_CACHE_DIR=' . $this->dir . '/cache');
		putenv('SITE_NEWS_DIR=' . $this->config->newsDir);
	}

	protected function tearDown(): void
	{
		Fixture::removeDir((string) getenv('SITE_LOG_DIR'));
		putenv('SITE_DATA_DIR');
		putenv('SITE_CACHE_DIR');
		putenv('SITE_NEWS_DIR=' . sys_get_temp_dir() . '/rodokmen-test-news-' . getmypid());
		Fixture::removeDir($this->dir);
		Fixture::removeDir($this->config->newsDir);
	}

	public function testNewsFollowTheData(): void
	{
		$home = (string) $this->get('/')->getBody();
		self::assertStringNotContainsString('Nově zjištěno', $home, 'the first data are not news');
		self::assertStringContainsString('href="/novinky"', $home, 'the footer links the news');
		self::assertStringContainsString('Zatím tu nic není', (string) $this->get('/novinky')->getBody());

		$this->writeData(Fixture::siteData());
		$home = (string) $this->get('/')->getBody();
		self::assertStringContainsString('Nově zjištěno', $home);
		self::assertStringContainsString('1 nový předek, 1 předek nově doložený zápisem', $home);
		self::assertStringContainsString('href="/osoba/josef-novak-1960"', $home);
		self::assertStringContainsString('href="/osoba/marie-mala-1992"', $home);
		self::assertStringContainsString('badge-new', $home, 'not seen yet');

		$news = $this->get('/novinky');
		$page = (string) $news->getBody();
		self::assertSame(200, $news->getStatusCode());
		self::assertStringContainsString('Noví předci', $page);
		self::assertStringContainsString('Nově doloženi zápisem z matriky', $page);
		self::assertStringContainsString('id="novinka-1"', $page);
		self::assertStringStartsWith(News::CookieName . '=1; Path=/;', $news->getHeaderLine('Set-Cookie'));

		self::assertStringNotContainsString('badge-new', (string) $this->get('/', ['rk_news' => '1'])->getBody(), 'seen on /novinky');

		// Rollback: the data are what they were before the news.
		$this->writeData(self::olderData());
		self::assertStringNotContainsString('Nově zjištěno', (string) $this->get('/')->getBody());
		self::assertStringContainsString('Zatím tu nic není', (string) $this->get('/novinky')->getBody());
	}

	public function testCookieNewerThanTheHistoryIsNotSeen(): void
	{
		$this->get('/');
		$this->writeData(Fixture::siteData());

		// The history was restored from an older backup: the visitor's cookie names an entry it never had.
		self::assertStringContainsString('badge-new', (string) $this->get('/', ['rk_news' => '99'])->getBody());
	}

	public function testPersonNoLongerDocumentedIsLeftOut(): void
	{
		$this->get('/');
		$this->writeData(Fixture::siteData());
		$this->get('/');

		// A later correction: Marie is probable again, Josef stays.
		$data = Fixture::siteData();
		self::assertIsArray($data['people']);
		self::assertIsArray($data['people']['marie-mala-1992']);
		$data['people']['marie-mala-1992']['st'] = 'prob';
		$this->writeData($data);

		$home = (string) $this->get('/')->getBody();
		self::assertStringContainsString('1 nový předek', $home);
		self::assertStringNotContainsString('nově doložený', $home);
	}

	public function testUnwritableNewsFolderDoesNotBreakTheHomePage(): void
	{
		file_put_contents($this->config->newsDir, 'a file, not a folder');

		try {
			$response = $this->get('/');
		} finally {
			unlink($this->config->newsDir);
		}

		self::assertSame(200, $response->getStatusCode());
		self::assertStringNotContainsString('Nově zjištěno', (string) $response->getBody());
	}

	/**
	 * The fixture without Josef and with Marie not documented yet.
	 *
	 * @return array<string, mixed>
	 */
	private static function olderData(): array
	{
		$data = Fixture::siteData();
		self::assertIsArray($data['people']);
		unset($data['people']['josef-novak-1960']);
		self::assertIsArray($data['people']['marie-mala-1992']);
		$data['people']['marie-mala-1992']['st'] = 'prob';

		return $data;
	}

	/** @param array<string, mixed> $data */
	private function writeData(array $data): void
	{
		file_put_contents($this->dir . '/site.json', json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
	}

	/**
	 * A fresh application for every request: the data are read once per request, like on the server.
	 *
	 * @param array<string, string> $cookies
	 */
	private function get(string $uri, array $cookies = []): ResponseInterface
	{
		$request = Fixture::logIn(new ServerRequest(['REMOTE_ADDR' => '127.0.0.1'], [], 'http://localhost' . $uri, 'GET'), $this->config);

		return Kernel::create(dirname(__DIR__, 2))->handle($request->withCookieParams([...$request->getCookieParams(), ...$cookies]));
	}
}
