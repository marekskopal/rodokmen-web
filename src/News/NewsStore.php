<?php

declare(strict_types=1);

namespace Rodokmen\Site\News;

use InvalidArgumentException;
use JsonException;
use Rodokmen\Site\Config;
use Rodokmen\Site\Data\ArrayReader;
use Rodokmen\Site\Data\InvalidDataException;
use const JSON_PRETTY_PRINT;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;
use const LOCK_EX;
use const LOCK_UN;

/**
 * The news history in SITE_NEWS_DIR: news.json (the entries) and snapshot.json (the index of the data the history is
 * up to date with, to compare the next data against). Changes run under an exclusive lock and replace the files
 * atomically, so readers need no lock. The folder is outside the data folder, which every upload replaces.
 */
final readonly class NewsStore
{
	private const HistoryName = 'news.json';

	private const SnapshotName = 'snapshot.json';

	private const LockName = 'news.lock';

	private const Version = 1;

	public function __construct(private Config $config)
	{
	}

	public function history(): NewsHistory
	{
		$data = $this->read(self::HistoryName);

		return $data !== null
			? $this->parse(
				self::HistoryName,
				static fn (): NewsHistory => NewsHistory::fromReader($data),
			)
			: NewsHistory::empty();
	}

	/** Brings the history up to date with the data of the index $current and returns it. */
	public function refresh(NewsIndex $current, int $now): NewsHistory
	{
		// The usual case – the data did not change – needs neither the lock nor the snapshot.
		$history = $this->history();
		if ($history->hash === $current->hash()) {
			return $history;
		}

		$dir = $this->config->newsDir;
		if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
			throw new NewsStoreException('Cannot create the folder of the news: ' . $dir);
		}

		$lock = @fopen($dir . '/' . self::LockName, 'c');
		if ($lock === false) {
			throw new NewsStoreException('Cannot open the lock of the news in ' . $dir);
		}

		try {
			if (!flock($lock, LOCK_EX)) {
				throw new NewsStoreException('Cannot lock the news in ' . $dir);
			}

			// Another request may have done it meanwhile.
			$history = $this->history();
			$updated = $history->withIndex($current, $this->snapshot(), $now);
			if ($updated !== $history) {
				// The snapshot first: when writing the history fails then, the next look finds nothing new instead of
				// reporting this change a second time.
				$this->write(self::SnapshotName, ['version' => self::Version, 'index' => $current->toArray()]);
				$this->write(self::HistoryName, ['version' => self::Version, ...$updated->toArray()]);
			}
		} finally {
			flock($lock, LOCK_UN);
			fclose($lock);
		}

		return $updated;
	}

	/** The index the history is up to date with; null when there is none (or it cannot be read, e.g. a broken file). */
	private function snapshot(): ?NewsIndex
	{
		try {
			$data = $this->read(self::SnapshotName);

			return $data !== null
				? $this->parse(
					self::SnapshotName,
					static fn (): NewsIndex => NewsIndex::fromReader($data->object('index')),
				)
				: null;
		} catch (NewsStoreException) {
			// Only the news of this one change are lost: the next data are compared with these.
			return null;
		}
	}

	/** The file's content checked for the version; null when there is no file. */
	private function read(string $name): ?ArrayReader
	{
		$file = $this->config->newsDir . '/' . $name;
		if (!is_file($file)) {
			return null;
		}

		$json = @file_get_contents($file);
		if ($json === false) {
			throw new NewsStoreException('Cannot read ' . $file);
		}

		return $this->parse($name, static function () use ($json, $name): ArrayReader {
			$data = ArrayReader::of(json_decode($json, true, 16, JSON_THROW_ON_ERROR), $name);
			$version = $data->int('version');
			if ($version !== self::Version) {
				throw new InvalidDataException(sprintf('unknown version %d (expected %d)', $version, self::Version));
			}

			return $data;
		});
	}

	/**
	 * @param callable(): T $parse
	 * @return T
	 * @template T
	 */
	private function parse(string $name, callable $parse): mixed
	{
		try {
			return $parse();
		} catch (JsonException | InvalidDataException | InvalidArgumentException $e) {
			throw new NewsStoreException(
				'Broken file of the news ' . $this->config->newsDir . '/' . $name . ': ' . $e->getMessage(),
				0,
				$e,
			);
		}
	}

	/** @param array<string, mixed> $data */
	private function write(string $name, array $data): void
	{
		$json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

		$file = $this->config->newsDir . '/' . $name;
		$temp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
		if (@file_put_contents($temp, $json . "\n") === false || !@rename($temp, $file)) {
			@unlink($temp);

			throw new NewsStoreException('Cannot write ' . $file);
		}
	}
}
