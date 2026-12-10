<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Statistics;

use Rodokmen\Site\Data\Model\Evidence;

/** How many of the 2^n ancestors of one generation are in the tree, by how they are documented. */
final readonly class GenerationCompleteness
{
	public function __construct(
		public int $gen,
		/** 2^gen: every person has two parents, four grandparents, … */
		public int $slots,
		/** @var array<string, int> persons by Evidence value, every case present, in the order of Evidence::cases() */
		public array $byEvidence,
	) {
	}

	/** Ancestors whose identity is known (an entry of unknown identity only holds the slot). */
	public function known(): int
	{
		return array_sum($this->byEvidence) - $this->byEvidence[Evidence::Unknown->value];
	}

	/** Slots without any entry in the tree; never negative (an ancestor in two slots is in the data once). */
	public function missing(): int
	{
		return max(0, $this->slots - array_sum($this->byEvidence));
	}

	/** Share of the known ancestors in the generation, 0–1. */
	public function share(): float
	{
		return min(1.0, $this->known() / $this->slots);
	}
}
