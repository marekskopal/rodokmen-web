<?php

declare(strict_types=1);

namespace Rodokmen\Site\Share;

use Closure;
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
 * The share links in one JSON file (SITE_SHARE_DIR/shares.json). Every change runs under an exclusive lock of a
 * separate lock file and replaces the file atomically (rename), so readers need no lock and never see half of it.
 * Links that stopped working more than RetentionDays ago are dropped on every change.
 */
final class ShareStore
{
	public const RetentionDays = 30;

	private const FileName = 'shares.json';

	private const LockName = 'shares.lock';

	private const Version = 1;

	public function __construct(private readonly Config $config)
	{
	}

	/** @return list<Share> newest first */
	public function all(): array
	{
		$shares = array_values($this->read());
		usort($shares, static fn (Share $a, Share $b): int => [$b->created, $b->id] <=> [$a->created, $a->id]);

		return $shares;
	}

	public function find(string $id): ?Share
	{
		return $this->read()[$id] ?? null;
	}

	/**
	 * Adds a new share. Changes of an existing one go through update(), which works on the stored copy: a copy read
	 * earlier could bring back a link revoked meanwhile or lose its uses.
	 */
	public function add(Share $share, ?int $now = null): void
	{
		$this->change(static function (array $shares) use ($share): array {
			if (isset($shares[$share->id])) {
				throw new ShareStoreException('A share link with the id ' . $share->id . ' already exists');
			}
			$shares[$share->id] = $share;

			return $shares;
		}, $now);
	}

	/**
	 * Changes the share with the id; null when there is none.
	 *
	 * @param Closure(Share): Share $change
	 */
	public function update(string $id, Closure $change, ?int $now = null): ?Share
	{
		$shares = $this->change(static function (array $shares) use ($id, $change): array {
			if (isset($shares[$id])) {
				$shares[$id] = $change($shares[$id]);
			}

			return $shares;
		}, $now);

		// Null also when the change ended a link long enough ago for it to be dropped right away.
		return $shares[$id] ?? null;
	}

	/**
	 * @param Closure(array<string, Share>): array<string, Share> $change
	 * @return array<string, Share> the links as written
	 */
	private function change(Closure $change, ?int $now): array
	{
		$now ??= time();
		$dir = $this->config->shareDir;
		if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
			throw new ShareStoreException('Cannot create the folder of the share links: ' . $dir);
		}

		$lock = @fopen($dir . '/' . self::LockName, 'c');
		if ($lock === false) {
			throw new ShareStoreException('Cannot open the lock of the share links in ' . $dir);
		}

		try {
			if (!flock($lock, LOCK_EX)) {
				throw new ShareStoreException('Cannot lock the share links in ' . $dir);
			}
			$shares = $change($this->read());
			$limit = $now - self::RetentionDays * 86400;
			$shares = array_filter($shares, static fn (Share $share): bool => ($share->endedAt($now) ?? $now) > $limit);
			$this->write($shares);
		} finally {
			flock($lock, LOCK_UN);
			fclose($lock);
		}

		return $shares;
	}

	/** @return array<string, Share> by id */
	private function read(): array
	{
		$file = $this->file();
		if (!is_file($file)) {
			return [];
		}

		$json = @file_get_contents($file);
		if ($json === false) {
			throw new ShareStoreException('Cannot read ' . $file);
		}

		try {
			$data = ArrayReader::of(json_decode($json, true, 16, JSON_THROW_ON_ERROR), self::FileName);
			$version = $data->int('version');
			if ($version !== self::Version) {
				throw new InvalidDataException(sprintf('unknown version %d (expected %d)', $version, self::Version));
			}
			$shares = [];
			foreach ($data->list('shares') as $item) {
				$share = Share::fromReader($item);
				$shares[$share->id] = $share;
			}
		} catch (JsonException | InvalidDataException | InvalidArgumentException $e) {
			// Never go on with an empty list: the next change would overwrite every link.
			throw new ShareStoreException('Broken file of the share links ' . $file . ': ' . $e->getMessage(), 0, $e);
		}

		return $shares;
	}

	/** @param array<string, Share> $shares */
	private function write(array $shares): void
	{
		$json = json_encode(
			[
				'version' => self::Version,
				'shares' => array_values(
					array_map(static fn (Share $share): array => $share->toArray(), $shares),
				)],
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
		);

		$file = $this->file();
		$temp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
		if (@file_put_contents($temp, $json . "\n") === false || !@rename($temp, $file)) {
			@unlink($temp);

			throw new ShareStoreException('Cannot write ' . $file);
		}
	}

	private function file(): string
	{
		return $this->config->shareDir . '/' . self::FileName;
	}
}
