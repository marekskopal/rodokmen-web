<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Poster\Pdf;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\View\Poster\Pdf\PdfException;
use Rodokmen\Site\View\Poster\Pdf\ProcessRunner;

final class ProcessRunnerTest extends TestCase
{
	public function testReturnsTheStandardOutput(): void
	{
		self::assertSame("10.05.1\n", new ProcessRunner()->run(['/bin/sh', '-c', 'echo 10.05.1; echo noise >&2'], 5));
	}

	public function testAFailureCarriesTheErrorOutput(): void
	{
		try {
			new ProcessRunner()->run(['/bin/sh', '-c', 'echo Page 1; echo Unrecoverable error >&2; exit 3'], 5);
			self::fail('the program failed');
		} catch (PdfException $exception) {
			self::assertSame('sh failed (3): Unrecoverable error', $exception->getMessage());
		}
	}

	public function testAProgramThatTakesTooLongIsStopped(): void
	{
		$start = microtime(true);

		try {
			new ProcessRunner()->run(['/bin/sh', '-c', 'exec sleep 10'], 1);
			self::fail('the time ran out');
		} catch (PdfException $exception) {
			self::assertStringContainsString('sh ran out of time (1 s)', $exception->getMessage());
		}

		self::assertLessThan(5, microtime(true) - $start);
	}

	public function testAMissingProgramFails(): void
	{
		$this->expectException(PdfException::class);

		new ProcessRunner()->run(['/nonexistent/program'], 5);
	}
}
