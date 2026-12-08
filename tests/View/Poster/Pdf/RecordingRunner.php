<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Poster\Pdf;

use Rodokmen\Site\View\Poster\Pdf\CommandRunner;

/**
 * Pretends to run the programs: remembers the commands (but the question for Ghostscript's version) and the files they
 * read, and writes what they would.
 */
final class RecordingRunner implements CommandRunner
{
	/** @var list<list<string>> */
	public array $commands = [];

	/** @var array<string, string> name and content of every file a command read */
	public array $inputs = [];

	/** @param string $version what gs --version says */
	public function __construct(private readonly string $version = '10.05.1')
	{
	}

	public function run(array $command, int $timeout): string
	{
		if ($command[1] === '--version') {
			return $this->version . "\n";
		}

		$this->commands[] = $command;
		$output = '';
		foreach ($command as $k => $argument) {
			if (is_file($argument)) {
				$this->inputs[basename($argument)] = (string) file_get_contents($argument);
			}
			// rsvg-convert --output=…, gs -o …
			if (str_starts_with($argument, '--output=')) {
				$output = substr($argument, 9);
			} elseif ($argument === '-o') {
				$output = $command[$k + 1] ?? '';
			}
		}

		$plain = in_array('-dCompressPages=false', $command, true);
		file_put_contents($output, $plain ? "%PDF\n0 0 0 rg\n" : '%PDF from ' . basename($command[0]));

		return '';
	}
}
