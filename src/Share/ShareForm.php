<?php

declare(strict_types=1);

namespace Rodokmen\Site\Share;

use DateTimeImmutable;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\Stories;

/**
 * The form of a new share link (/sdileni/novy) and of its extension: the submitted fields, checked against the data,
 * and the errors to show next to them. Field names and values are Czech like the rest of the website's addresses.
 */
final readonly class ShareForm
{
	/** Choices of the validity: value => label; "datum" takes the date from the field "datum". */
	public const Validities = [
		'1' => '1 den',
		'7' => '7 dní',
		'30' => '30 dní',
		'365' => '1 rok',
		'0' => 'bez omezení',
		'datum' => 'do data…',
	];

	public const DefaultValidity = '30';

	public const MaxDepth = 12;

	private const MaxLabel = 80;

	private const StoryNone = '';

	private const StoryMain = 'hlavni';

	private const StoryAll = 'vse';

	private const StoryLinePrefix = 'rod:';

	public function __construct(
		public string $label = '',
		/** '' none, "hlavni", "vse" or "rod:<line>" */
		public string $story = '',
		public string $root = '',
		/** '' = all generations */
		public string $depth = '',
		public bool $hideLiving = true,
		public string $validity = self::DefaultValidity,
		/** YYYY-MM-DD for the validity "datum" */
		public string $date = '',
		/** @var array<string, string> error message by field */
		public array $errors = [],
	) {
	}

	/** @param array<mixed> $query the prefilled form: ?pribeh=hlavni|vse|rod:<line>&predci=<person> */
	public static function prefilled(array $query): self
	{
		return new self(story: self::field($query, 'pribeh'), root: self::field($query, 'predci'));
	}

	/** @param array<mixed> $body */
	public static function submitted(array $body): self
	{
		return new self(
			label: self::field($body, 'popis'),
			story: self::field($body, 'pribeh'),
			root: self::field($body, 'predci'),
			depth: self::field($body, 'hloubka'),
			hideLiving: self::field($body, 'skryt') === '1',
			validity: self::field($body, 'platnost'),
			date: self::field($body, 'datum'),
		);
	}

	public static function storyValue(?string $line, bool $main): string
	{
		return $main ? self::StoryMain : self::StoryLinePrefix . ($line ?? '');
	}

	public static function allStoriesValue(): string
	{
		return self::StoryAll;
	}

	/** The form with its errors, or the new share when there are none. */
	public function validate(Repository $repository, Stories $stories, int $now): self|Share
	{
		[$story, $line] = $this->parseStory($stories);
		$root = $this->root !== '' ? $repository->person($this->root)?->slug : null;
		$depth = $this->depth !== '' && ctype_digit($this->depth) ? (int) $this->depth : null;
		$expires = self::expires($this->validity, $this->date, $now);

		$errors = $this->errors($story, $root, $depth, $expires);
		if ($errors !== [] || $story === null || $expires === false) {
			return $this->withErrors($errors);
		}

		return new Share(
			id: Share::newId(),
			label: trim($this->label),
			created: $now,
			expires: $expires,
			story: $story,
			storyLine: $line,
			ancestorsRoot: $root,
			ancestorsDepth: $root !== null ? $depth : null,
			hideLiving: $this->hideLiving,
		);
	}

	/** @return array<string, string> error message by field */
	private function errors(?ShareStory $story, ?string $root, ?int $depth, int|false|null $expires): array
	{
		return array_filter([
			'popis' => mb_strlen(trim($this->label)) > self::MaxLabel ? 'Nejvýš ' . self::MaxLabel . ' znaků.' : null,
			'pribeh' => match (true) {
				$story === null => 'Takový příběh tu není.',
				$story === ShareStory::None && $this->root === '' => 'Vyberte příběh nebo předky, které chcete sdílet.',
				default => null,
			},
			'predci' => $this->root !== '' && $root === null ? 'Taková osoba tu není.' : null,
			'hloubka' => $this->depth !== '' && ($depth === null || $depth < 1 || $depth > self::MaxDepth) ? 'Vyberte počet generací.' : null,
			'platnost' => $expires === false ? ($this->validity === 'datum' ? 'Zadejte datum v budoucnosti.' : 'Vyberte platnost.') : null,
		], static fn (?string $error): bool => $error !== null);
	}

	/**
	 * Unix time a link chosen now with the validity stops working: null = never, false = not a valid choice. A date
	 * means the end of that day.
	 */
	public static function expires(string $validity, string $date, int $now): int|false|null
	{
		if ($validity === '0') {
			return null;
		}
		if ($validity !== 'datum') {
			return isset(self::Validities[$validity]) ? $now + (int) $validity * 86400 : false;
		}

		$day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
		if ($day === false || $day->format('Y-m-d') !== $date) {
			return false;
		}

		$end = $day->setTime(23, 59, 59)->getTimestamp();

		return $end > $now ? $end : false;
	}

	/** @return array{ShareStory|null, string|null} the story (null when unknown) and the line of a line's story */
	private function parseStory(Stories $stories): array
	{
		return match (true) {
			$this->story === self::StoryNone => [ShareStory::None, null],
			$this->story === self::StoryMain => [$stories->main() !== null ? ShareStory::Main : null, null],
			$this->story === self::StoryAll => [$stories->all() !== [] ? ShareStory::All : null, null],
			str_starts_with($this->story, self::StoryLinePrefix) => $this->lineStory(
				$stories,
				substr($this->story, strlen(self::StoryLinePrefix)),
			),
			default => [null, null],
		};
	}

	/** @return array{ShareStory|null, string|null} */
	private function lineStory(Stories $stories, string $line): array
	{
		$story = $stories->forLine($line);
		if ($story === null) {
			return [null, null];
		}

		// The main story has its own choice: it stays shared even if web.json moves it to another line.
		return $story->main ? [ShareStory::Main, null] : [ShareStory::Line, $line];
	}

	/** @param array<string, string> $errors */
	private function withErrors(array $errors): self
	{
		return new self($this->label, $this->story, $this->root, $this->depth, $this->hideLiving, $this->validity, $this->date, $errors);
	}

	/** @param array<mixed> $fields */
	private static function field(array $fields, string $name): string
	{
		$value = $fields[$name] ?? '';

		return is_string($value) ? trim($value) : '';
	}
}
