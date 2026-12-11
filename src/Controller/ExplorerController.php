<?php

declare(strict_types=1);

namespace Rodokmen\Site\Controller;

use League\Route\Http\Exception\NotFoundException;
use MarekSkopal\Router\Attribute\RouteGet;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Rodokmen\Site\Data\HomePerson;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Share\ShareScope;
use Rodokmen\Site\View\AncestorTable;
use Rodokmen\Site\View\FanChart;
use Rodokmen\Site\View\View;

/**
 * The ancestors of a person: the explorer (also for the guests of a share link), the full tree, the fan chart and
 * the printable list.
 */
final readonly class ExplorerController
{
	private const ExplorerDepth = 3;

	public function __construct(
		private Repository $repository,
		private HomePerson $homePerson,
		private View $view,
		private FanChart $fanChart,
		private AncestorTable $ancestorTable,
	)
	{
	}

	/** @param array<string, string> $args */
	#[RouteGet('/predci[/{slug}]')]
	public function explorer(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$guest = $this->view->guest();
		if ($guest !== null) {
			return $this->guestExplorer($guest, $args['slug'] ?? '');
		}

		$homeSlug = $this->homePerson->slug($request);
		$person = $this->repository->person($args['slug'] ?? $homeSlug);
		if ($person === null) {
			throw new NotFoundException();
		}

		$generations = $this->repository->ancestorGenerations($person->slug, self::ExplorerDepth);
		$deeper = [];
		foreach ($generations[array_key_last($generations)] as $slug) {
			$deeper[] = $slug !== null && count($generations) > self::ExplorerDepth
				? $this->repository->ancestorCount($slug)
				: 0;
		}

		return $this->view->page('explorer', [
			'title' => 'Předci – ' . $person->name,
			'nav' => 'explorer',
			'person' => $person,
			'generations' => $generations,
			'deeper' => $deeper,
			'path' => $this->repository->pathBetween($person->slug, $homeSlug),
			'home' => $this->repository->person($homeSlug),
			'child' => $this->repository->person($person->child),
		]);
	}

	/**
	 * The explorer for a guest of a share link: only the shared person and their ancestors up to the depth of the
	 * link (AuthMiddleware lets through only those), no descendants, the trail leads to the shared person.
	 */
	private function guestExplorer(ShareScope $guest, string $slug): ResponseInterface
	{
		$person = $this->repository->person($slug);
		$root = $guest->root();
		if ($person === null || $root === null || !$guest->allowsPerson($person->slug)) {
			throw new NotFoundException();
		}

		$above = $guest->depthAbove($person->slug);
		$generations = $this->repository->ancestorGenerations($person->slug, min(self::ExplorerDepth, $above ?? self::ExplorerDepth));
		$deeper = array_map(
			static fn (?string $ancestor): int => $ancestor !== null && count($generations) > self::ExplorerDepth ? $guest->ancestorCount(
				$ancestor,
			) : 0,
			$generations[array_key_last($generations)],
		);
		$child = $this->repository->person($person->child);

		return $this->view->page('explorer', [
			'title' => 'Předci – ' . $person->name,
			'nav' => 'explorer',
			'person' => $person,
			'generations' => $generations,
			'deeper' => $deeper,
			'path' => $this->repository->pathBetween($person->slug, $root->slug),
			'home' => $root,
			'child' => $child !== null && $guest->allowsPerson($child->slug) ? $child : null,
			// The link ends here although the tree goes on.
			'limited' => count($generations) === 1 && $this->repository->ancestorCount($person->slug) > 0,
		]);
	}

	/**
	 * Numbered list of a person's ancestors for printing (or saving as PDF); ?generace=N limits the generations,
	 * ?zapisy=1 adds the transcriptions of the register entries.
	 *
	 * @param array<string, string> $args
	 */
	#[RouteGet('/predci/{slug}/tisk')]
	public function printAncestors(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$person = $this->repository->person($args['slug']);
		if ($person === null) {
			throw new NotFoundException();
		}

		$available = $this->ancestorTable->availableDepth($person);
		$query = $request->getQueryParams();
		$requested = $query['generace'] ?? null;
		// At least one generation when there is any (the choice offers 1 … available)
		$depth = is_string($requested) && ctype_digit($requested)
			? max(min(1, $available), min($available, (int) $requested))
			: $available;

		return $this->view->page('print-ancestors', [
			'title' => 'Vývod předků – ' . $person->name,
			'nav' => 'explorer',
			'person' => $person,
			'generations' => $this->ancestorTable->build($person, $depth),
			'depth' => $depth,
			'available' => $available,
			'transcripts' => ($query['zapisy'] ?? null) === '1',
		]);
	}

	/**
	 * Complete ancestor tree of a person, drawn left to right.
	 *
	 * @param array<string, string> $args
	 */
	#[RouteGet('/strom[/{slug}]')]
	public function fullTree(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$homeSlug = $this->homePerson->slug($request);
		$person = $this->repository->person($args['slug'] ?? $homeSlug);
		if ($person === null) {
			throw new NotFoundException();
		}

		return $this->view->page('tree', [
			'title' => 'Celý strom – ' . $person->name,
			'nav' => 'explorer',
			'wide' => true,
			'person' => $person,
			'generations' => $this->repository->ancestorPlaces($person->slug, AncestorTable::MaxDepth),
			'count' => $this->repository->ancestorCount($person->slug),
			'home' => $this->repository->person($homeSlug),
		]);
	}

	/**
	 * Ancestors of a person as a 360° fan chart; ?generace=N limits the number of rings.
	 *
	 * @param array<string, string> $args
	 */
	#[RouteGet('/vejir[/{slug}]')]
	public function fan(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$homeSlug = $this->homePerson->slug($request);
		$person = $this->repository->person($args['slug'] ?? $homeSlug);
		if ($person === null) {
			throw new NotFoundException();
		}

		$available = $this->fanChart->availableDepth($person);
		$requested = $request->getQueryParams()['generace'] ?? null;
		$depth = is_string($requested) && ctype_digit($requested) ? (int) $requested : FanChart::DefaultDepth;
		$depth = max(1, min($available, $depth));

		return $this->view->page('fan', [
			'title' => 'Vějíř předků – ' . $person->name,
			'nav' => 'explorer',
			'wide' => true,
			'person' => $person,
			'depth' => $depth,
			'available' => $available,
			'svg' => $this->fanChart->render($person, $depth),
			'legend' => $this->fanChart->legend($person, $depth),
			'count' => $this->repository->ancestorCount($person->slug),
			'home' => $this->repository->person($homeSlug),
		]);
	}
}
