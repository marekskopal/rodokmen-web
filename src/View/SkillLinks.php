<?php

declare(strict_types=1);

namespace Rodokmen\Site\View;

use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use Rodokmen\Site\Share\ShareScope;

/**
 * Links in the skill's texts (stories, interesting facts) point to the pages of the skill's own website:
 * /osoba/<slug>/, /zdroj/<key>/, /rod/<slug>/, /rodina/<id>/. Here the addresses have no trailing slash,
 * a register entry is /zapis/<key> and families have no page of their own (the link is dropped, its text kept).
 *
 * A guest of a share link gets only links to the pages of the link: a person leads to their ancestors (/predci)
 * when the link shares them, every other page of the website is dropped. Links to other websites stay.
 */
final readonly class SkillLinks
{
	/** First path segment on the skill's website => the same page here. */
	private const Renamed = ['zdroj' => 'zapis'];

	/** Pages the skill's website has and this one does not. */
	private const Missing = ['rodina'];

	/** Single pages of the skill's website => their counterpart here (the list of lines is on the home page). */
	private const Moved = ['rody' => '/'];

	public function __construct(private ?ShareScope $guest = null)
	{
	}

	public function __invoke(DocumentParsedEvent $event): void
	{
		$links = [];
		foreach ($event->getDocument()->iterator() as $node) {
			if ($node instanceof Link) {
				$links[] = $node;
			}
		}

		foreach ($links as $link) {
			$url = self::rewrite($link->getUrl());
			if ($url !== null && $this->guest !== null) {
				$url = self::forGuest($url, $this->guest);
			}
			if ($url !== null) {
				$link->setUrl($url);

				continue;
			}
			foreach ($link->children() as $child) {
				$link->insertBefore($child);
			}
			$link->detach();
		}
	}

	/** The address of a local page (as rewrite() returns it) for the guest; null when the link does not share it. */
	public static function forGuest(string $url, ShareScope $guest): ?string
	{
		if (!str_starts_with($url, '/') || str_starts_with($url, '//')) {
			return $url;
		}

		$path = substr($url, 0, strcspn($url, '?#'));
		$segments = explode('/', trim($path, '/'));
		if ($segments[0] === 'osoba' && count($segments) === 2) {
			$slug = rawurldecode($segments[1]);

			return $guest->allowsPerson($slug) ? '/predci/' . rawurlencode($slug) : null;
		}

		// Without the query (the guest's pages need none), with the anchor (a heading of a story).
		$hash = strpos($url, '#');

		return $guest->allowsPath($path) ? $path . ($hash !== false ? substr($url, $hash) : '') : null;
	}

	/** The address on this website; null when it has no such page. Other than local links are kept. */
	public static function rewrite(string $url): ?string
	{
		if (!str_starts_with($url, '/') || str_starts_with($url, '//')) {
			return $url;
		}

		$end = strcspn($url, '?#');
		$segments = explode('/', trim(substr($url, 0, $end), '/'));
		$rest = substr($url, $end);
		if (in_array($segments[0], self::Missing, true) && count($segments) > 1) {
			return null;
		}
		if (count($segments) === 1 && isset(self::Moved[$segments[0]])) {
			return self::Moved[$segments[0]] . $rest;
		}
		$segments[0] = self::Renamed[$segments[0]] ?? $segments[0];

		return '/' . implode('/', $segments) . $rest;
	}
}
