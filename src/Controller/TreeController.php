<?php

declare(strict_types=1);

namespace Rodokmen\Site\Controller;

use DateTimeImmutable;
use Laminas\Diactoros\Response\RedirectResponse;
use League\Route\Http\Exception\NotFoundException;
use MarekSkopal\Router\Attribute\RouteGet;
use MarekSkopal\Router\Attribute\RoutePost;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Rodokmen\Site\Auth\Auth;
use Rodokmen\Site\Data\HomePerson;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Model\Story;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\News\News;
use Rodokmen\Site\View\Anniversaries;
use Rodokmen\Site\View\LineSummaries;
use Rodokmen\Site\View\MapPlaces;
use Rodokmen\Site\View\View;

/**
 * Home page, person detail, family lines, the generations overview and the choice of the home person.
 */
final readonly class TreeController
{
	public function __construct(
		private Repository $repository,
		private HomePerson $homePerson,
		private Auth $auth,
		private View $view,
		private LineSummaries $lineSummaries,
		private Stories $stories,
		private News $news,
		private MapPlaces $mapPlaces,
		private Anniversaries $anniversaries,
	)
	{
	}

	#[RouteGet('/')]
	public function home(ServerRequestInterface $request): ResponseInterface
	{
		return $this->view->page('home', [
			'title' => $this->repository->title(),
			'nav' => 'home',
			'home' => $this->repository->person($this->homePerson->slug($request)),
			'cards' => $this->lineSummaries->all(),
			'stats' => $this->repository->stats(),
			'stories' => $this->storyTitles(),
			'story' => $this->stories->main(),
			'otherStories' => array_values(array_filter($this->stories->all(), static fn (Story $story): bool => !$story->main)),
			'intro' => $this->repository->siteConfig()->intro,
			'mapPlaces' => $this->mapPlaces->all(),
			'needsMap' => $this->repository->places() !== [],
			'news' => $this->news->latest(),
			'newsSeen' => $this->news->seen($request),
			'anniversaries' => $this->anniversaries->month(new DateTimeImmutable('today'), $this->view->guest()),
		]);
	}

	/** @param array<string, string> $args */
	#[RouteGet('/osoba/{slug}')]
	public function person(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$person = $this->repository->person($args['slug']);
		if ($person === null) {
			throw new NotFoundException();
		}
		if ($person->slug !== $args['slug']) {
			return new RedirectResponse($this->view->personUrl($person->slug), 301);
		}

		$homeSlug = $this->homePerson->slug($request);
		$ownFamily = $this->repository->family($person->ownFamily);

		return $this->view->page('person', [
			'title' => $person->name,
			'nav' => 'explorer',
			'person' => $person,
			'records' => $this->repository->recordsByKeys($person->records),
			'places' => $this->repository->placesOf($person->slug),
			'needsMap' => $this->repository->placesOf($person->slug) !== [],
			'path' => $this->repository->pathBetween($person->slug, $homeSlug),
			'home' => $this->repository->person($homeSlug),
			'isHome' => $person->slug === $homeSlug,
			'siblings' => $person->siblings(),
			'relatives' => $person->otherRelatives(),
			// Half-siblings come from another marriage, so they are not children of this couple.
			'childSiblings' => $ownFamily?->otherChildren() ?? [],
			'line' => $this->repository->lineByNumber($person->line),
			'ownFamily' => $ownFamily,
			'documents' => $person->docs,
		]);
	}

	/** @param array<string, string> $args */
	#[RouteGet('/rod/{slug}')]
	public function line(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$line = $this->repository->line($args['slug']);
		if ($line === null) {
			throw new NotFoundException();
		}

		return $this->view->page('line', [
			'title' => 'Rod ' . $line->name,
			'nav' => 'home',
			'summary' => $this->lineSummaries->of($line),
			'byGeneration' => $this->lineSummaries->generations($line),
			'story' => $this->stories->forLine($line->slug),
		]);
	}

	#[RouteGet('/generace')]
	public function generations(ServerRequestInterface $request): ResponseInterface
	{
		$byGeneration = [];
		foreach ($this->repository->people() as $person) {
			$byGeneration[$person->gen][] = $person;
		}
		ksort($byGeneration);
		foreach ($byGeneration as &$people) {
			usort($people, static fn (Person $a, Person $b): int => $a->k <=> $b->k);
		}
		unset($people);

		$rod = $request->getQueryParams()['rod'] ?? null;
		$line = is_string($rod) ? $rod : '';

		return $this->view->page('generations', [
			'title' => 'Generace',
			'nav' => 'generations',
			'byGeneration' => $byGeneration,
			'lines' => $this->repository->lines(),
			'activeLine' => $this->repository->line($line) !== null ? $line : '',
		]);
	}

	/** @param array<string, string> $args */
	#[RoutePost('/vychozi/{slug}')]
	public function setHome(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$person = $this->repository->person($args['slug']);
		if ($person === null) {
			throw new NotFoundException();
		}

		$reset = $person->slug === $this->homePerson->defaultSlug();
		$cookie = HomePerson::CookieName . '=' . ($reset ? '' : rawurlencode($person->slug))
			. '; Path=/; SameSite=Lax; HttpOnly'
			. '; Expires=' . gmdate('D, d M Y H:i:s', $reset ? 1 : time() + 365 * 86400) . ' GMT'
			. ($this->auth->isHttps($request) ? '; Secure' : '');

		return (new RedirectResponse($this->view->explorerUrl($person->slug)))->withAddedHeader('Set-Cookie', $cookie);
	}

	/** @return list<string> */
	private function storyTitles(): array
	{
		$text = $this->repository->markdown('zajimavosti') ?? '';
		preg_match_all('/^##\s+(.+)$/m', $text, $matches);

		return array_slice($matches[1], 0, 4);
	}
}
