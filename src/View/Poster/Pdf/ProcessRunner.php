<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Poster\Pdf;

/** CommandRunner with proc_open: the output is read while the program runs, so that a full pipe cannot stop it. */
final readonly class ProcessRunner implements CommandRunner
{
	/** How much of the end of each output is kept: the programs write their files themselves. */
	private const Kept = 4000;

	/** How long one wait for output may take, in microseconds. */
	private const Wait = 200000;

	public function run(array $command, int $timeout): string
	{
		$process = @proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
		$output = $pipes[1] ?? null;
		$errorOutput = $pipes[2] ?? null;
		if ($process === false || !is_resource($output) || !is_resource($errorOutput)) {
			throw new PdfException('Cannot start ' . $command[0]);
		}

		[$standard, $errors, $timedOut] = $this->drain($output, $errorOutput, microtime(true) + $timeout);
		if ($timedOut) {
			proc_terminate($process, 9);
		}

		$status = proc_close($process);
		if ($timedOut) {
			throw new PdfException(sprintf('%s ran out of time (%d s)', basename($command[0]), $timeout));
		}

		if ($status !== 0) {
			throw new PdfException(sprintf('%s failed (%d): %s', basename($command[0]), $status, trim($errors)));
		}

		return $standard;
	}

	/**
	 * Reads both pipes until the program closes them or the time is up; keeps the end of each.
	 *
	 * @param resource $output
	 * @param resource $errorOutput
	 * @return array{string, string, bool} the standard output, the error output, whether the time ran out
	 */
	private function drain(mixed $output, mixed $errorOutput, float $deadline): array
	{
		$pipes = [$output, $errorOutput];
		$texts = ['', ''];
		$open = $pipes;
		foreach ($pipes as $pipe) {
			stream_set_blocking($pipe, false);
		}

		while ($open !== [] && microtime(true) < $deadline) {
			$read = $open;
			$write = null;
			$except = null;
			// A failed wait (e.g. interrupted by a signal) is tried again: the deadline still ends the loop.
			if (@stream_select($read, $write, $except, 0, self::Wait) === false) {
				usleep(self::Wait);

				continue;
			}

			foreach ($read as $pipe) {
				$k = $pipe === $output ? 0 : 1;
				$texts[$k] = substr($texts[$k] . fread($pipe, 65536), -self::Kept);
				$open = feof($pipe) ? $this->close($open, $pipe) : $open;
			}
		}

		$timedOut = $open !== [] && microtime(true) >= $deadline;
		foreach ($open as $pipe) {
			fclose($pipe);
		}

		return [$texts[0], $texts[1], $timedOut];
	}

	/**
	 * Closes a pipe the program has finished writing to.
	 *
	 * @param list<resource> $open
	 * @param resource $pipe
	 * @return list<resource> the pipes still open
	 */
	private function close(array $open, mixed $pipe): array
	{
		fclose($pipe);

		return array_values(array_filter($open, static fn (mixed $other): bool => $other !== $pipe));
	}
}
