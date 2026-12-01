<?php

declare(strict_types=1);

namespace Rodokmen\Site\Controller;

use Laminas\Diactoros\Response\EmptyResponse;
use Laminas\Diactoros\Response\RedirectResponse;
use Laminas\Diactoros\Response\TextResponse;
use League\Route\Http\Exception\NotFoundException;
use MarekSkopal\Router\Attribute\RouteGet;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Rodokmen\Site\Data\Model\Record;
use Rodokmen\Site\Data\Model\Story;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\Http\ETag;
use Rodokmen\Site\Search\SearchIndex;
use Rodokmen\Site\View\MapData;
use Rodokmen\Site\View\MapMigrations;
use Rodokmen\Site\View\View;

/**
 * Map, parish records, documents, notes and search.
 */
final readonly class SourcesController
{
	/** Markdown notes exported by the skill: URL => [file, title]. */
	private const Notes = [
		'zajimavosti' => ['zajimavosti', 'Zajímavosti'],
		'denik' => ['denik', 'Deník hledání'],
	];

	public function __construct(
		private Repository $repository,
		private Stories $stories,
		private View $view,
		private MapData $mapData,
		private MapMigrations $mapMigrations,
		private SearchIndex $searchIndex,
	)
	{
	}

	#[RouteGet('/mapa')]
	public function map(): ResponseInterface
	{
		$places = $this->mapData->places();

		return $this->view->page('map', [
			'title' => 'Mapa',
			'nav' => 'map',
			'places' => $places,
			'migrations' => $this->mapMigrations->all(),
			'range' => $this->mapData->range($places),
			'lines' => $this->repository->lines(),
		]);
	}

	#[RouteGet('/zapisy')]
	public function records(): ResponseInterface
	{
		$records = $this->repository->records();
		usort($records, static fn (Record $a, Record $b): int => $a->year() <=> $b->year());

		return $this->view->page('records', [
			'title' => 'Zápisy z matrik',
			'nav' => 'records',
			'records' => $records,
		]);
	}

	/** @param array<string, string> $args */
	#[RouteGet('/zapis/{key}')]
	public function record(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$record = $this->repository->record($args['key']);
		if ($record === null) {
			throw new NotFoundException();
		}

		return $this->view->page('record', [
			'title' => $record->title,
			'nav' => 'records',
			'record' => $record,
		]);
	}

	#[RouteGet('/dokumenty')]
	public function documents(): ResponseInterface
	{
		return $this->view->page('documents', [
			'title' => 'Fotografie a dokumenty',
			'nav' => 'documents',
			'documents' => $this->repository->documents(),
		]);
	}

	#[RouteGet('/hledame')]
	public function openQuestions(): ResponseInterface
	{
		return $this->view->page('questions', [
			'title' => 'Co ještě hledáme',
			'nav' => 'notes',
			'issues' => $this->repository->issues(),
			'hypotheses' => $this->repository->hypotheses(),
			'archive' => $this->repository->markdown('dotazy'),
		]);
	}

	/** @param array<string, string> $args */
	#[RouteGet('/{note:zajimavosti|denik}')]
	public function note(ServerRequestInterface $request, array $args): ResponseInterface
	{
		[$file, $title] = self::Notes[$args['note']];
		$text = $this->repository->markdown($file);
		if ($text === null) {
			throw new NotFoundException();
		}

		return $this->view->page('note', [
			'title' => $title,
			'nav' => 'notes',
			'html' => $this->view->markdown($text),
			'wide' => $args['note'] === 'denik',
		]);
	}

	/** The main story; its address is the one of its line (/pribeh/<line>) when the line is known. */
	#[RouteGet('/pribeh')]
	public function mainStory(): ResponseInterface
	{
		$story = $this->stories->main();
		if ($story === null) {
			throw new NotFoundException();
		}
		if ($story->line !== null) {
			return new RedirectResponse($story->url(), 301);
		}

		return $this->storyPage($story);
	}

	/** @param array<string, string> $args */
	#[RouteGet('/pribeh/{line}')]
	public function story(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$story = $this->stories->forLine($args['line']);
		if ($story === null) {
			throw new NotFoundException();
		}

		return $this->storyPage($story);
	}

	#[RouteGet('/pribehy')]
	public function storyList(): ResponseInterface
	{
		$stories = $this->visibleStories();
		if ($stories === []) {
			throw new NotFoundException();
		}

		return $this->view->page('stories', [
			'title' => 'Příběhy rodů',
			'nav' => 'story',
			'stories' => $stories,
		]);
	}

	#[RouteGet('/hledat')]
	public function search(ServerRequestInterface $request): ResponseInterface
	{
		return $this->view->page('search', [
			'title' => 'Hledat',
			'nav' => 'search',
			'query' => self::queryString($request, 'q'),
		]);
	}

	/** Compact index for client-side search; 304 while the browser has the index of the current data. */
	#[RouteGet('/data/hledani.json')]
	public function searchIndex(ServerRequestInterface $request): ResponseInterface
	{
		$fingerprint = $this->searchIndex->fingerprint();
		$etag = '"' . $fingerprint . '"';
		$headers = ['Cache-Control' => 'private, max-age=300', 'ETag' => $etag];
		if (ETag::matches($request, $etag)) {
			return new EmptyResponse(304, $headers);
		}

		return new TextResponse($this->searchIndex->json($fingerprint), 200, ['Content-Type' => 'application/json', ...$headers]);
	}

	private function storyPage(Story $story): ResponseInterface
	{
		return $this->view->page('story', [
			'title' => $story->title,
			'nav' => 'story',
			'story' => $story,
			'html' => $this->view->markdown($story->text),
			'more' => count($this->visibleStories()) > 1,
		]);
	}

	/** @return list<Story> all stories, for a guest those of their share link */
	private function visibleStories(): array
	{
		return $this->view->guest()?->stories() ?? $this->stories->all();
	}

	private static function queryString(ServerRequestInterface $request, string $name): string
	{
		$value = $request->getQueryParams()[$name] ?? null;

		return is_string($value) ? $value : '';
	}
}
