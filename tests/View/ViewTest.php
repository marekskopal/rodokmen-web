<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Data\Model\Evidence;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\SiteDataLoader;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\Image\Thumbnails;
use Rodokmen\Site\Image\WebpResizer;
use Rodokmen\Site\Tests\Support\Fixture;
use Rodokmen\Site\Tests\Support\Images;
use Rodokmen\Site\View\View;
use Stringable;

final class ViewTest extends TestCase
{
	private string $dir;

	private Repository $repository;

	private View $view;

	protected function setUp(): void
	{
		$this->dir = Fixture::dataDir();
		$config = Fixture::config($this->dir);
		$this->repository = new Repository($config, new SiteDataLoader($config));
		$this->view = new View($config, $this->repository, new Stories($this->repository), new Thumbnails($config, new WebpResizer()));
	}

	protected function tearDown(): void
	{
		Fixture::removeDir($this->dir);
	}

	public function testEscape(): void
	{
		self::assertSame('&lt;a href=&quot;x&quot;&gt;&#039;', $this->view->e('<a href="x">\''));
		self::assertSame('5', $this->view->e(5));
		self::assertSame('', $this->view->e(null));
		self::assertSame('', $this->view->e(['array']));
		self::assertSame('ok', $this->view->e(new class implements Stringable {
			public function __toString(): string
			{
				return 'ok';
			}
		}));
	}

	public function testSrcsetListsTheWebpCopiesAtTheirRealWidths(): void
	{
		Images::jpeg($this->dir . '/img/krest.jpg', 1000, 500);
		$config = Fixture::config($this->dir);
		$view = new View($config, $this->repository, new Stories($this->repository), new Thumbnails($config, new WebpResizer(), true));

		self::assertSame(
			' srcset="/obrazek/nahled/480/krest.webp 480w, /obrazek/nahled/960/krest.webp 960w, /obrazek/nahled/1440/krest.webp 1000w"'
			. ' sizes="(max-width: 860px) 100vw, 800px"',
			$view->srcset('krest', '(max-width: 860px) 100vw, 800px'),
		);

		Images::jpeg($this->dir . '/img/maly.jpg', 300, 200);
		self::assertSame(
			' srcset="/obrazek/nahled/480/maly.webp 300w" sizes="240px"',
			$view->srcset('maly', '240px'),
			'a small source is listed once, at its own width',
		);
		self::assertSame('', $view->srcset('chybi', '240px'), 'no source');

		$withoutWebp = new View(
			$config,
			$this->repository,
			new Stories($this->repository),
			new Thumbnails($config, new WebpResizer(), false),
		);
		self::assertSame('', $withoutWebp->srcset('krest', '240px'));
	}

	public function testUrls(): void
	{
		self::assertSame('/osoba/jan%20nov%C3%A1k', $this->view->personUrl('jan novák'));
		self::assertSame('/predci/jan', $this->view->explorerUrl('jan'));
		self::assertSame('/obrazek/nahled/a.jpg', $this->view->imageUrl('a'));
		self::assertSame('/obrazek/plny/a.jpg', $this->view->imageUrl('a', true));
	}

	public function testPersonLink(): void
	{
		$link = $this->view->personLink('jan-novak-1990');

		self::assertStringContainsString('href="/osoba/jan-novak-1990"', $link);
		self::assertStringContainsString('Jan Novák', $link);
		self::assertStringContainsString('--c:#336699', $link);
		self::assertSame('<span class="muted">neuveden</span>', $this->view->personLink(null, 'neuveden'));
		self::assertSame('<span class="muted">neznámý</span>', $this->view->personLink('nikdo'));
	}

	public function testLineDot(): void
	{
		self::assertSame('', $this->view->lineDot(null));
		self::assertStringContainsString('--c:#336699', $this->view->lineDot(8));
	}

	public function testStatusAndYears(): void
	{
		$jan = $this->repository->person('jan-novak-1990');
		self::assertNotNull($jan);

		self::assertStringContainsString('badge-doc', $this->view->status($jan));
		self::assertStringContainsString('doloženo', $this->view->status($jan));
		self::assertSame('1990 – ?', $this->view->years($jan));
	}

	public function testStatusMark(): void
	{
		self::assertStringContainsString('stm-doc', $this->view->statusMark(Evidence::Documented));
		self::assertStringContainsString('doloženo matrikou', $this->view->statusMark(Evidence::Documented));
		self::assertStringContainsString('stm-prob', $this->view->statusMark(Evidence::Probable));
		self::assertStringContainsString('údaj od rodiny', $this->view->statusMark(Evidence::Family));
		self::assertStringContainsString('stm-mh', $this->view->statusMark(Evidence::ForeignTree));
		self::assertSame('', $this->view->statusMark(Evidence::Unknown));
	}

	public function testPlural(): void
	{
		self::assertSame('1 osoba', $this->view->plural(1, 'osoba', 'osoby', 'osob'));
		self::assertSame('3 osoby', $this->view->plural(3, 'osoba', 'osoby', 'osob'));
		self::assertSame('5 osob', $this->view->plural(5, 'osoba', 'osoby', 'osob'));
		self::assertSame('0 osob', $this->view->plural(0, 'osoba', 'osoby', 'osob'));
	}

	public function testJsonAndMarkdown(): void
	{
		self::assertSame('{&quot;a&quot;:&quot;č/&lt;&quot;}', $this->view->json(['a' => 'č/<']));
		self::assertStringContainsString('<h2>Nadpis</h2>', $this->view->markdown('## Nadpis'));
		self::assertStringNotContainsString('<script>', $this->view->markdown('<script>alert(1)</script>'));
	}

	public function testMarkdownLinksLeadToThePagesOfThisWebsite(): void
	{
		$html = $this->view->markdown(Fixture::Story);

		self::assertStringContainsString('<a href="/osoba/josef-novak-1960">Josef Novák</a>', $html);
		self::assertStringContainsString('<a href="/zapis/praha_krest_jan_novak_1990">zápisu</a>', $html);
		self::assertStringContainsString('<a href="/rod/novakovi">rodu Nováků</a>', $html);
		self::assertStringContainsString('celá rodina Josefa patří', $html, 'a family has no page: only the text is kept');
	}

	public function testHelpers(): void
	{
		self::assertSame('Rodiče', $this->view->generationName(1));
		self::assertSame('5. generace předků', $this->view->generationName(5));
	}

	public function testStoryLinks(): void
	{
		$stories = new Stories($this->repository);
		$main = $stories->main();
		$line = $stories->forLine('malovi');
		self::assertNotNull($main);
		self::assertNotNull($line);

		self::assertSame('Přečíst příběh Nováků', $this->view->storyButton($main));
		self::assertSame('Přečíst příběh', $this->view->storyButton($line));
		self::assertSame('/pribeh/novakovi', $main->url());
		self::assertSame('/pribeh/malovi', $line->url());
		self::assertSame(['/pribehy', 'Příběhy'], $this->view->storyMenu());

		unlink($this->dir . '/md/pribeh-malovi.md');
		$view = new View(
			Fixture::config($this->dir),
			$this->repository,
			new Stories($this->repository),
			new Thumbnails(Fixture::config($this->dir), new WebpResizer()),
		);
		self::assertSame(['/pribeh/novakovi', 'Příběh Nováků'], $view->storyMenu(), 'one story: the menu leads to it');
	}

	public function testRenderAndPage(): void
	{
		$html = $this->view->render('search', ['query' => '<b>']);
		self::assertStringContainsString('value="&lt;b&gt;"', $html);

		$response = $this->view->page('error', ['title' => 'Chyba', 'message' => 'Něco'], 500);
		self::assertSame(500, $response->getStatusCode());
		$body = (string) $response->getBody();
		self::assertStringContainsString('Chyba · Rodokmen Testových', $body);
		self::assertStringContainsString('Testovací patička', $body);
	}

	public function testSearchHintDefaultsToGenericExample(): void
	{
		self::assertSame('Např. příjmení, obec, řemeslo…', $this->view->searchHint());

		$config = Fixture::config($this->dir, searchHint: 'Např. Novák, Lomnice');
		self::assertSame(
			'Např. Novák, Lomnice',
			(new View(
				$config,
				$this->repository,
				new Stories($this->repository),
				new Thumbnails($config, new WebpResizer()),
			))->searchHint(),
		);
	}
}
