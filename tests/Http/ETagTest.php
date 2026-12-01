<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\Http;

use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rodokmen\Site\Http\ETag;

final class ETagTest extends TestCase
{
	#[DataProvider('provideIfNoneMatch')]
	public function testMatches(string $ifNoneMatch, bool $expected): void
	{
		$request = (new ServerRequest([], [], '/data/hledani.json'))->withHeader('If-None-Match', $ifNoneMatch);

		self::assertSame($expected, ETag::matches($request, '"abc"'));
	}

	/** @return iterable<string, array{string, bool}> */
	public static function provideIfNoneMatch(): iterable
	{
		yield 'the same tag' => ['"abc"', true];
		yield 'weakened by a compressing proxy' => ['W/"abc"', true];
		yield 'one of several' => ['"old", W/"abc"', true];
		yield 'any' => ['*', true];
		yield 'another tag' => ['"abd"', false];
		yield 'no quotes' => ['abc', false];
		yield 'none' => ['', false];
	}

	public function testNoHeader(): void
	{
		self::assertFalse(ETag::matches(new ServerRequest([], [], '/'), '"abc"'));
	}
}
