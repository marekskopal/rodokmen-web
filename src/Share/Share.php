<?php

declare(strict_types=1);

namespace Rodokmen\Site\Share;

use InvalidArgumentException;
use Rodokmen\Site\Data\ArrayReader;

/**
 * A share link: a story and/or the ancestors of one person, opened without the family password until it expires
 * or is revoked. Only the id is stored; the link itself is the id with its signature (ShareToken).
 */
final readonly class Share
{
	public function __construct(
		/** Random hex id, the public part of the link. */
		public string $id,
		/** Whom the link is for, e.g. "teta Jana" (shown to the guest and in the list of links). */
		public string $label,
		public int $created,
		/** Unix time the link stops working; null = never. */
		public ?int $expires,
		public ShareStory $story = ShareStory::None,
		/** The line of ShareStory::Line. */
		public ?string $storyLine = null,
		/** The person whose ancestors are shared; null = no ancestors. */
		public ?string $ancestorsRoot = null,
		/** Generations above the person the guest may see; null = all. */
		public ?int $ancestorsDepth = null,
		/** Show only the names of persons who may be living (LivingGuard). */
		public bool $hideLiving = true,
		/** Unix time the link was revoked; null = not revoked. */
		public ?int $revoked = null,
		/** How many times the link has been opened. */
		public int $uses = 0,
		public ?int $lastUsed = null,
	) {
		if (preg_match('/^[0-9a-f]{16}$/', $id) !== 1) {
			throw new InvalidArgumentException('Share id must be 16 hex characters');
		}
		if ($story === ShareStory::None && $ancestorsRoot === null) {
			throw new InvalidArgumentException('A share must open a story or ancestors');
		}
		if (($story === ShareStory::Line) !== ($storyLine !== null)) {
			throw new InvalidArgumentException('A line is given exactly for the story of a line');
		}
		if ($ancestorsDepth !== null && ($ancestorsDepth < 1 || $ancestorsRoot === null)) {
			throw new InvalidArgumentException('The depth of the ancestors is at least 1 and needs a person');
		}
	}

	public static function newId(): string
	{
		return bin2hex(random_bytes(8));
	}

	public function isActive(int $now): bool
	{
		return $this->revoked === null && ($this->expires === null || $this->expires > $now);
	}

	/** When the link stopped working (revoked or expired), null while it works. */
	public function endedAt(int $now): ?int
	{
		if ($this->revoked !== null) {
			return $this->expires !== null ? min($this->revoked, $this->expires) : $this->revoked;
		}

		return $this->expires !== null && $this->expires <= $now ? $this->expires : null;
	}

	public function sharesStories(): bool
	{
		return $this->story !== ShareStory::None;
	}

	public function sharesAncestors(): bool
	{
		return $this->ancestorsRoot !== null;
	}

	public function revoke(int $now): self
	{
		return $this->revoked !== null ? $this : $this->with(revoked: $now);
	}

	public function withExpires(?int $expires): self
	{
		return $this->with(expires: $expires, setExpires: true);
	}

	public function used(int $now): self
	{
		return $this->with(uses: $this->uses + 1, lastUsed: $now);
	}

	/** @return array<string, string|int|bool|null> */
	public function toArray(): array
	{
		return [
			'id' => $this->id,
			'label' => $this->label,
			'created' => $this->created,
			'expires' => $this->expires,
			'story' => $this->story->value,
			'storyLine' => $this->storyLine,
			'ancestorsRoot' => $this->ancestorsRoot,
			'ancestorsDepth' => $this->ancestorsDepth,
			'hideLiving' => $this->hideLiving,
			'revoked' => $this->revoked,
			'uses' => $this->uses,
			'lastUsed' => $this->lastUsed,
		];
	}

	public static function fromReader(ArrayReader $r): self
	{
		return new self(
			id: $r->string('id'),
			label: $r->string('label', ''),
			created: $r->int('created'),
			expires: $r->nullableInt('expires'),
			story: ShareStory::tryFrom($r->string('story', 'none')) ?? ShareStory::None,
			storyLine: $r->nullableString('storyLine'),
			ancestorsRoot: $r->nullableString('ancestorsRoot'),
			ancestorsDepth: $r->nullableInt('ancestorsDepth'),
			hideLiving: $r->bool('hideLiving', true),
			revoked: $r->nullableInt('revoked'),
			uses: $r->int('uses', 0),
			lastUsed: $r->nullableInt('lastUsed'),
		);
	}

	/** A copy with other expiry, revocation or use; null keeps the value, except $expires with $setExpires. */
	private function with(
		?int $revoked = null,
		?int $uses = null,
		?int $lastUsed = null,
		?int $expires = null,
		bool $setExpires = false,
	): self
	{
		return new self(
			id: $this->id,
			label: $this->label,
			created: $this->created,
			expires: $setExpires ? $expires : $this->expires,
			story: $this->story,
			storyLine: $this->storyLine,
			ancestorsRoot: $this->ancestorsRoot,
			ancestorsDepth: $this->ancestorsDepth,
			hideLiving: $this->hideLiving,
			revoked: $revoked ?? $this->revoked,
			uses: $uses ?? $this->uses,
			lastUsed: $lastUsed ?? $this->lastUsed,
		);
	}
}
