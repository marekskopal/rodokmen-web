<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster\Pdf;

/** Runs a program (without a shell) and waits for it; returns what it wrote to the standard output. */
interface CommandRunner
{
	/**
	 * Throws PdfException when the program cannot start, fails or runs out of time.
	 *
	 * @param non-empty-list<string> $command the program and its arguments
	 */
	public function run(array $command, int $timeout): string;
}
