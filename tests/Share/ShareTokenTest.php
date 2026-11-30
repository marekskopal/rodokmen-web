<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Share;

use LogicException;
use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Config;
use Rodokmen\Site\Share\ShareToken;
use Rodokmen\Site\Tests\Support\Fixture;

final class ShareTokenTest extends TestCase
{
	private const Id = '0123456789abcdef';

	public function testRoundTrip(): void
	{
		$tokens = new ShareToken(Fixture::config('/nonexistent'));
		$token = $tokens->create(self::Id);

		self::assertMatchesRegularExpression('/^' . self::Id . '\.[0-9a-f]{32}$/', $token);
		self::assertSame($token, $tokens->create(self::Id), 'the same link can be shown again');
		self::assertSame(self::Id, $tokens->verify($token));
	}

	public function testTamperedTokenIsRejected(): void
	{
		$tokens = new ShareToken(Fixture::config('/nonexistent'));
		$token = $tokens->create(self::Id);
		$signature = substr($token, 17);

		self::assertNull($tokens->verify('fedcba9876543210.' . $signature), 'other id');
		self::assertNull($tokens->verify(self::Id . '.' . strrev($signature)));
		self::assertNull($tokens->verify(self::Id));
		self::assertNull($tokens->verify($token . '0'));
		self::assertNull($tokens->verify(strtoupper($token)));
		self::assertNull($tokens->verify(''));
	}

	public function testOtherSecretInvalidatesAndPasswordDoesNot(): void
	{
		$config = Fixture::config('/nonexistent');
		$token = new ShareToken($config)->create(self::Id);

		self::assertNull(new ShareToken(self::with($config, secret: str_repeat('x', 40)))->verify($token));
		self::assertSame(self::Id, new ShareToken(self::with($config, passwordHash: 'other'))->verify($token));
	}

	public function testShortSecretSignsNothing(): void
	{
		$config = self::with(Fixture::config('/nonexistent'), secret: 'short');
		$tokens = new ShareToken($config);

		self::assertFalse($tokens->isConfigured());
		self::assertNull($tokens->verify(self::Id . '.' . substr(hash_hmac('sha256', 'share|' . self::Id, 'short'), 0, 32)));

		$this->expectException(LogicException::class);
		$tokens->create(self::Id);
	}

	private static function with(Config $config, ?string $secret = null, ?string $passwordHash = null): Config
	{
		return new Config(
			rootDir: $config->rootDir,
			dataDir: $config->dataDir,
			cacheDir: $config->cacheDir,
			passwordHash: $passwordHash ?? $config->passwordHash,
			secret: $secret ?? $config->secret,
			defaultPerson: null,
			trustedProxies: [],
			loginDays: 30,
			forceHttps: false,
		);
	}
}
