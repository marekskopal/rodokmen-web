<?php

declare(strict_types=1);

namespace Rodokmen\Site\Search;

use Rodokmen\Site\Cache\PhpFileCache;
use Rodokmen\Site\Config;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\View\View;
use const ENT_HTML5;
use const ENT_QUOTES;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_UNICODE;

/**
 * The index of the client-side search: persons, register entries, stories and places. Rendering the markdown of all
 * stories is the expensive part, so the finished JSON is cached until the data change (its fingerprint, also the ETag).
 */
final readonly class SearchIndex
{
	/**
	 * Bump when the content of the index changes in code outside the files of code() (e.g. Repository, the models),
	 * so that the cached index and the browsers' copies expire.
	 */
	private const Format = 1;

	public function __construct(private Repository $repository, private Stories $stories, private View $view, private Config $config,)
	{
	}

	/**
	 * Fingerprint of the data the index is made of: site.json and the markdown files, by their real path (a sync
	 * release replaces the data directory behind a symlink), time and size – rsync or a copy changes them in place.
	 * The code that builds it counts too: the cache outlives an update of the image.
	 */
	public function fingerprint(): string
	{
		$dir = $this->config->dataDir;
		$fingerprint = realpath($dir) . '|' . self::Format;
		foreach ([$dir . '/site.json', ...self::markdownFiles($dir . '/md'), ...$this->code()] as $file) {
			$fingerprint .= "\n" . basename($file) . '|' . @filemtime($file) . '|' . @filesize($file);
		}

		return md5($fingerprint);
	}

	/**
	 * The index as JSON, from the cache while the data are the same.
	 *
	 * @param string|null $fingerprint the one the caller already has (its ETag), so that both belong to the same data
	 */
	public function json(?string $fingerprint = null): string
	{
		// One entry whose version is the fingerprint: an index of older data counts as missing and is overwritten.
		$cache = new PhpFileCache($this->config->cacheDir . '/search', $fingerprint ?? $this->fingerprint());
		$json = $cache->get('index');
		if (is_string($json)) {
			return $json;
		}

		$json = json_encode($this->items(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
		$cache->set('index', $json);

		return $json;
	}

	/** @return list<SearchItem> */
	public function items(): array
	{
		$items = [];
		foreach ($this->repository->people() as $person) {
			$items[] = new SearchItem(
				SearchItem::TypePerson,
				$person->name,
				trim($person->y . ' · ' . $person->rel, ' ·'),
				implode(' ', $person->facts) . ' ' . implode(' ', $this->repository->placeNamesOf($person->slug)),
				$this->view->personUrl($person->slug),
				$this->repository->lineColor($person->line),
			);
		}

		foreach ($this->repository->records() as $record) {
			$items[] = new SearchItem(
				SearchItem::TypeRecord,
				$record->title,
				$record->date,
				$record->summary . ' ' . $record->vdesc,
				'/zapis/' . rawurlencode($record->key),
				SearchItem::RecordColor,
			);
		}

		foreach ($this->stories->all() as $story) {
			$items[] = new SearchItem(
				SearchItem::TypeStory,
				$story->title,
				$story->lead,
				self::plainText($this->view->markdown($story->text)),
				$story->url(),
				$this->repository->lineColor($story->line?->k),
			);
		}

		foreach ($this->repository->places() as $place) {
			$items[] = new SearchItem(
				SearchItem::TypePlace,
				$place->name,
				'',
				'',
				'/mapa#' . rawurlencode($place->name),
				SearchItem::PlaceColor,
			);
		}

		return $items;
	}

	/**
	 * Code the index is made with: this class, its items, the addresses (View) and the libraries (the markdown
	 * renderer), so that an update of the website does not keep serving an index built by the old code.
	 *
	 * @return list<string>
	 */
	private function code(): array
	{
		$view = dirname(__DIR__) . '/View/View.php';

		return [__FILE__, __DIR__ . '/SearchItem.php', $view, $this->config->rootDir . '/vendor/composer/installed.php'];
	}

	/**
	 * The notes of the data, sorted (scandir, not glob: the data directory may contain glob's special characters).
	 *
	 * @return list<string>
	 */
	private static function markdownFiles(string $dir): array
	{
		$names = @scandir($dir);
		$files = [];
		foreach ($names === false ? [] : $names as $name) {
			if (str_ends_with($name, '.md')) {
				$files[] = $dir . '/' . $name;
			}
		}

		return $files;
	}

	/** Words of rendered markdown for the search, without the markup. */
	private static function plainText(string $html): string
	{
		$text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

		return trim((string) preg_replace('/\s+/u', ' ', $text));
	}
}
