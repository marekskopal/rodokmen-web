<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

use Laminas\Diactoros\Response\HtmlResponse;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;
use Psr\Http\Message\ResponseInterface;
use Rodokmen\Site\Config;
use Rodokmen\Site\Data\Model\Evidence;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Model\Story;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\Image\Thumbnails;
use Rodokmen\Site\Share\Guest;
use Rodokmen\Site\Share\ShareScope;
use Stringable;
use Throwable;
use const ENT_QUOTES;
use const ENT_SUBSTITUTE;
use const EXTR_SKIP;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * Renders plain PHP templates inside the common layout and offers small HTML helpers.
 */
final class View
{
	/** @var array<int, MarkdownConverter> by the id of the guest's scope, 0 for the family */
	private array $markdown = [];

	public function __construct(
		private readonly Config $config,
		private readonly Repository $repository,
		private readonly Stories $stories,
		private readonly Thumbnails $thumbnails,
		private readonly Guest $guest = new Guest(),
		/** Facts of a person for the timeline (person page, printed ancestors). */
		public readonly Timeline $timeline = new Timeline(),
	) {
	}

	/** @param array<string, mixed> $params */
	public function page(string $template, array $params = [], int $status = 200): ResponseInterface
	{
		$params['content'] = $this->render($template, $params);

		return new HtmlResponse($this->render('layout', $params), $status);
	}

	/** @param array<string, mixed> $params */
	public function render(string $template, array $params = []): string
	{
		$file = $this->config->rootDir . '/templates/' . $template . '.php';
		$params['v'] = $this;
		$params['repo'] = $this->repository;

		return (static function (string $__file, array $__params): string {
			extract($__params, EXTR_SKIP);
			ob_start();

			try {
				require $__file;
			} catch (Throwable $e) {
				// Drop the half-rendered output, otherwise it would leak before the error page.
				ob_end_clean();

				throw $e;
			}

			return (string) ob_get_clean();
		})($file, $params);
	}

	public function e(mixed $value): string
	{
		return htmlspecialchars(
			is_scalar($value) || $value instanceof Stringable ? (string) $value : '',
			ENT_QUOTES | ENT_SUBSTITUTE,
			'UTF-8',
		);
	}

	public function markdown(string $text): string
	{
		// Links depend on the guest (SkillLinks), so every scope has a converter of its own.
		$guest = $this->guest();
		$key = $guest !== null ? spl_object_id($guest) : 0;
		if (!isset($this->markdown[$key])) {
			// Only the current guest's converter is kept: a long-running process would otherwise hold one per request.
			$this->markdown = array_intersect_key($this->markdown, [0 => true]);
			$environment = new Environment(['html_input' => 'escape', 'allow_unsafe_links' => false]);
			$environment->addExtension(new CommonMarkCoreExtension());
			$environment->addExtension(new GithubFlavoredMarkdownExtension());
			$environment->addEventListener(DocumentParsedEvent::class, new SkillLinks($guest));
			$this->markdown[$key] = new MarkdownConverter($environment);
		}

		return (string) $this->markdown[$key]->convert($text);
	}

	/** The login form leading back to the page a guest is on. */
	public function guestLoginUrl(): string
	{
		return $this->guest->loginUrl();
	}

	/** The share link the page is shown through; null for the family. */
	public function guest(): ?ShareScope
	{
		return $this->guest->scope();
	}

	/** Example for the search field (SITE_SEARCH_HINT), so that it can name the family's own surnames and places. */
	public function searchHint(): string
	{
		return $this->config->searchHint !== '' ? $this->config->searchHint : 'Např. příjmení, obec, řemeslo…';
	}

	public function personUrl(string $slug): string
	{
		return '/osoba/' . rawurlencode($slug);
	}

	public function explorerUrl(string $slug): string
	{
		return '/predci/' . rawurlencode($slug);
	}

	public function hasImage(string $key): bool
	{
		return $this->thumbnails->exists($key);
	}

	public function imageUrl(string $key, bool $full = false): string
	{
		return '/obrazek/' . ($full ? 'plny' : 'nahled') . '/' . rawurlencode($key) . '.jpg';
	}

	/**
	 * ` srcset="…" sizes="…"` with the WebP copies of img/{key}.jpg, or '' when there are none (no WebP support, no
	 * source, a source too large to decode). Each candidate is described by its real width: a source narrower than a width is served at its own.
	 *
	 * @param string $sizes the image's displayed width, e.g. "(max-width: 860px) 100vw, 800px"
	 */
	public function srcset(string $key, string $sizes): string
	{
		$source = $this->thumbnails->resizableSize($key);
		if ($source === null) {
			return '';
		}

		$candidates = [];
		foreach (Thumbnails::Widths as $width) {
			$real = min($width, $source->width);
			$candidates[$real] ??= '/obrazek/nahled/' . $width . '/' . rawurlencode($key) . '.webp ' . $real . 'w';
		}

		return ' srcset="' . $this->e(implode(', ', $candidates)) . '" sizes="' . $this->e($sizes) . '"';
	}

	/** Link to a person, with the line colour dot. */
	public function personLink(?string $slug, ?string $fallback = null): string
	{
		$person = $this->repository->person($slug);
		if ($person === null) {
			return '<span class="muted">' . $this->e($fallback ?? 'neznámý') . '</span>';
		}

		return '<a class="plink" href="' . $this->e($this->personUrl($person->slug)) . '">'
			. $this->lineDot($person->line)
			. $this->e($person->name) . '</a>';
	}

	public function lineDot(?int $k): string
	{
		if ($k === null) {
			return '';
		}

		return '<span class="dot" style="--c:' . $this->e($this->repository->lineColor($k)) . '"></span>';
	}

	public function status(Person $person): string
	{
		return '<span class="badge badge-' . $person->st->value . '" title="' . $this->e($person->status) . '">'
			. $this->e($person->st->label()) . '</span>';
	}

	/**
	 * Small coloured shape for person cards (explorer, tree, legend): the card border colour
	 * already means the family line, so the documentation status needs its own mark. None for an unknown one.
	 */
	public function statusMark(Evidence $evidence): string
	{
		if ($evidence === Evidence::Unknown) {
			return '';
		}

		$label = $this->e($evidence->description());

		return '<span class="stm stm-' . $evidence->value . '" role="img" title="' . $label . '" aria-label="' . $label . '"></span>';
	}

	/** Lifespan for display: "1896 – ?" style, without the leading birth star for living people. */

	public function years(Person $person): string
	{
		// A share link that hides persons who may be living shows only their names.
		return $this->guest()?->hidesDetailsOf($person) === true ? '' : $person->y;
	}

	/** Heading of a generation of ancestors (0 = the home person). */
	public function generationName(int $gen): string
	{
		return [0 => 'Výchozí osoba', 1 => 'Rodiče', 2 => 'Prarodiče', 3 => 'Praprarodiče'][$gen] ?? $gen . '. generace předků';
	}

	/**
	 * Menu item of the stories (Stories::menu()); none on the error pages without data.
	 *
	 * @return array{string, string}|null [address, label]
	 */
	public function storyMenu(): ?array
	{
		if (!$this->repository->isAvailable()) {
			return null;
		}

		$guest = $this->guest();
		if ($guest === null) {
			return $this->stories->menu();
		}

		$stories = $guest->stories();

		return match (count($stories)) {
			0 => null,
			1 => [$stories[0]->url(), $stories[0]->title],
			default => ['/pribehy', 'Příběhy'],
		};
	}

	/** Label of the link to a story (web.json → pribeh.tlacitko for the main one). */
	public function storyButton(Story $story): string
	{
		$button = $this->repository->siteConfig()->story->button;

		return $story->main && $button !== '' ? $button : 'Přečíst příběh';
	}

	/** Czech plural: plural(1, 'osoba', 'osoby', 'osob'). */
	public function plural(int $n, string $one, string $few, string $many): string
	{
		$word = $n === 1 ? $one : ($n >= 2 && $n <= 4 ? $few : $many);

		return $n . ' ' . $word;
	}

	public function json(mixed $value): string
	{
		return $this->e(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
	}
}
