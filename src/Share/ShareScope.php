<?php

declare(strict_types=1);

namespace Rodokmen\Site\Share;

use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Model\Story;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\Stories;

/**
 * What the guest of one share link may see: the shared stories, and the shared person with their ancestors up to
 * the depth of the link (never their descendants). The data may have changed since the link was made: a story or
 * person that is gone is simply not shared any more.
 */
final class ShareScope
{
	/** @var array<string, int>|null generation above the shared person by slug, the person itself is 0 */
	private ?array $ancestors = null;

	private readonly LivingGuard $livingGuard;

	public function __construct(
		public readonly Share $share,
		private readonly Repository $repository,
		private readonly Stories $stories,
		private readonly int $currentYear,
	) {
		$this->livingGuard = new LivingGuard($repository);
	}

	/** @return list<Story> */
	public function stories(): array
	{
		return array_values(array_filter($this->stories->all(), $this->allowsStory(...)));
	}

	public function allowsStory(Story $story): bool
	{
		return match ($this->share->story) {
			ShareStory::None => false,
			ShareStory::All => true,
			ShareStory::Main => $story->main,
			ShareStory::Line => $story->line !== null && $story->line->slug === $this->share->storyLine,
		};
	}

	/** The shared person (null when not shared or no longer in the data). */
	public function root(): ?Person
	{
		return $this->share->ancestorsRoot !== null ? $this->repository->person($this->share->ancestorsRoot) : null;
	}

	/** Also for an old slug of the person (an alias in site.json), as the family's pages accept it. */
	public function allowsPerson(?string $slug): bool
	{
		if ($slug === null) {
			return false;
		}

		$ancestors = $this->ancestors();

		return isset($ancestors[$slug]) || isset($ancestors[$this->repository->person($slug)->slug ?? '']);
	}

	/**
	 * The shared person and their ancestors within the depth of the link.
	 *
	 * @return array<string, int> generation above the shared person by slug
	 */
	public function ancestors(): array
	{
		if ($this->ancestors !== null) {
			return $this->ancestors;
		}

		$root = $this->root();
		$this->ancestors = [];
		if ($root === null) {
			return $this->ancestors;
		}

		$this->ancestors[$root->slug] = 0;
		$queue = [$root->slug];
		while ($queue !== []) {
			$slug = array_shift($queue);
			$generation = $this->ancestors[$slug] + 1;
			if ($this->share->ancestorsDepth !== null && $generation > $this->share->ancestorsDepth) {
				continue;
			}

			$person = $this->repository->person($slug);
			foreach ([$person?->father, $person?->mother] as $parent) {
				if ($parent === null || isset($this->ancestors[$parent]) || $this->repository->person($parent) === null) {
					continue;
				}

				$this->ancestors[$parent] = $generation;
				$queue[] = $parent;
			}
		}

		return $this->ancestors;
	}

	/**
	 * Generations above the person the guest may still see; null = all, null also for a person outside the scope
	 * (check allowsPerson() first).
	 */
	public function depthAbove(string $slug): ?int
	{
		$generation = $this->ancestors()[$slug] ?? null;

		return $generation !== null && $this->share->ancestorsDepth !== null ? $this->share->ancestorsDepth - $generation : null;
	}

	/** Number of the person's ancestors the guest may see (Repository::ancestorCount within the scope). */
	public function ancestorCount(string $slug): int
	{
		if (!$this->allowsPerson($slug)) {
			return 0;
		}

		$count = 0;
		$queue = [$slug];
		$seen = [];
		while ($queue !== []) {
			$person = $this->repository->person(array_shift($queue));
			foreach ([$person?->father, $person?->mother] as $parent) {
				if ($parent === null || isset($seen[$parent]) || !$this->allowsPerson($parent)) {
					continue;
				}

				$seen[$parent] = true;
				$count++;
				$queue[] = $parent;
			}
		}

		return $count;
	}

	/** Whether the guest sees only the name of the person (the link hides persons who may be living). */
	public function hidesDetailsOf(Person $person): bool
	{
		return $this->share->hideLiving && $this->livingGuard->mayBeLiving($person, $this->currentYear);
	}

	/** Where the link opens: the first shared story, otherwise the ancestors; null when nothing shared is left. */
	public function startUrl(): ?string
	{
		$stories = $this->stories();
		if ($stories !== []) {
			return $stories[0]->url();
		}

		$root = $this->root();

		return $root !== null ? '/predci/' . rawurlencode($root->slug) : null;
	}

	/** Whether the guest may open the page at the path (without the query). */
	public function allowsPath(string $path): bool
	{
		$segments = explode('/', trim($path, '/'));
		$page = $segments[0];
		$argument = isset($segments[1]) ? rawurldecode($segments[1]) : null;
		if (count($segments) > 2) {
			return false;
		}

		return match ($page) {
			'pribeh' => $this->allowsStoryPath($argument),
			'pribehy' => $argument === null && count($this->stories()) > 1,
			// Plain /predci shows the family's home person, usually a descendant of the shared one.
			'predci' => $this->allowsPerson($argument),
			default => false,
		};
	}

	private function allowsStoryPath(?string $line): bool
	{
		$story = $line === null ? $this->stories->main() : $this->stories->forLine($line);

		return $story !== null && $this->allowsStory($story);
	}
}
