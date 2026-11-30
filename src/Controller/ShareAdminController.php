<?php

declare(strict_types=1);

namespace Rodokmen\Site\Controller;

use Laminas\Diactoros\Response\RedirectResponse;
use League\Route\Http\Exception\NotFoundException;
use MarekSkopal\Router\Attribute\RouteGet;
use MarekSkopal\Router\Attribute\RoutePost;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Rodokmen\Site\Auth\Auth;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\Data\Stories;
use Rodokmen\Site\Http\TrustedProxies;
use Rodokmen\Site\Share\Share;
use Rodokmen\Site\Share\ShareForm;
use Rodokmen\Site\Share\ShareListItem;
use Rodokmen\Site\Share\ShareStore;
use Rodokmen\Site\Share\ShareStoreException;
use Rodokmen\Site\Share\ShareStory;
use Rodokmen\Site\Share\ShareToken;
use Rodokmen\Site\View\View;

/**
 * The family's management of the share links: the list (/sdileni), a new link and its extension and revocation.
 * Only for visitors logged in with the password: AuthMiddleware never lets a guest of a link this far.
 */
final readonly class ShareAdminController
{
	public function __construct(
		private ShareStore $store,
		private ShareToken $tokens,
		private Repository $repository,
		private Stories $stories,
		private Auth $auth,
		private TrustedProxies $proxies,
		private View $view,
		private LoggerInterface $logger,
	) {
	}

	#[RouteGet('/sdileni')]
	public function list(ServerRequestInterface $request): ResponseInterface
	{
		$now = time();
		$new = $request->getQueryParams()['novy'] ?? null;

		return $this->view->page('shares', [
			'title' => 'Sdílené odkazy',
			'items' => array_map(fn (Share $share): ShareListItem => $this->item($request, $share, $now), $this->store->all()),
			'new' => is_string($new) ? $new : null,
			'configured' => $this->tokens->isConfigured(),
			'now' => $now,
		]);
	}

	#[RouteGet('/sdileni/novy')]
	public function form(ServerRequestInterface $request): ResponseInterface
	{
		return $this->formPage(ShareForm::prefilled($request->getQueryParams()));
	}

	#[RoutePost('/sdileni')]
	public function create(ServerRequestInterface $request): ResponseInterface
	{
		$this->checkSameSite($request);
		$body = $request->getParsedBody();
		$form = ShareForm::submitted(is_array($body) ? $body : []);
		if (!$this->tokens->isConfigured()) {
			return $this->formPage($form, 503);
		}

		$now = time();
		$result = $form->validate($this->repository, $this->stories, $now);
		if ($result instanceof ShareForm) {
			return $this->formPage($result, 422);
		}

		return $this->write(function () use ($result, $now): void {
			$this->store->add($result, $now);
			$this->logger->info('Share link created', ['id' => $result->id]);
		}, '/sdileni?novy=' . $result->id . '#odkaz-' . $result->id);
	}

	/** @param array<string, string> $args */
	#[RoutePost('/sdileni/{id:[0-9a-f]{16}}/prodlouzit')]
	public function extend(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$this->checkSameSite($request);
		$body = $request->getParsedBody();
		$field = static fn (string $name): string => is_array($body) && is_string($body[$name] ?? null) ? $body[$name] : '';
		$now = time();
		$expires = ShareForm::expires($field('platnost'), $field('datum'), $now);
		if ($expires === false) {
			return $this->error(
				'Neplatná délka platnosti',
				'Vyberte, jak dlouho má odkaz ještě platit, nebo zadejte datum v budoucnosti.',
				422,
			);
		}

		return $this->write(function () use ($args, $expires, $now): void {
			$this->store->update(
				$args['id'],
				static fn (Share $share): Share => $share->revoked === null ? $share->withExpires($expires) : $share,
				$now,
			)
				?? throw new NotFoundException();
		}, '/sdileni#odkaz-' . $args['id']);
	}

	/** @param array<string, string> $args */
	#[RoutePost('/sdileni/{id:[0-9a-f]{16}}/zrusit')]
	public function revoke(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$this->checkSameSite($request);
		$now = time();

		return $this->write(function () use ($args, $now): void {
			$this->store->update(
				$args['id'],
				static fn (Share $share): Share => $share->revoke($now),
				$now,
			) ?? throw new NotFoundException();
			$this->logger->info('Share link revoked', ['id' => $args['id']]);
		}, '/sdileni#odkaz-' . $args['id']);
	}

	private function formPage(ShareForm $form, int $status = 200): ResponseInterface
	{
		$people = $this->repository->people();
		usort($people, static fn (Person $a, Person $b): int => [$a->gen, $a->name] <=> [$b->gen, $b->name]);

		return $this->view->page('share-form', [
			'title' => 'Nový odkaz ke sdílení',
			'form' => $form,
			'stories' => $this->stories->all(),
			'people' => $people,
			'configured' => $this->tokens->isConfigured(),
		], $status);
	}

	private function item(ServerRequestInterface $request, Share $share, int $now): ShareListItem
	{
		// The address the visitor used: behind a trusted proxy its X-Forwarded-Host and -Proto, without the port of
		// the upstream (nginx forwards to e.g. 127.0.0.1:8080 by default), like SecurityHeaders::redirectToHttps.
		$uri = $request->getUri();
		$scheme = $this->auth->isHttps($request) ? 'https' : 'http';
		$host = $this->proxies->host($request);
		$port = $scheme === $uri->getScheme() && $host === $uri->getHost() ? $uri->getPort() : null;
		$origin = $scheme . '://' . $host . ($port !== null ? ':' . $port : '');

		return new ShareListItem(
			$share,
			$this->tokens->isConfigured() ? $origin . '/s/' . $this->tokens->create($share->id) : '',
			$this->contents($share),
			$share->isActive($now),
		);
	}

	private function contents(Share $share): string
	{
		$parts = [];
		$line = $share->storyLine !== null ? $this->stories->forLine($share->storyLine) : null;
		$parts[] = match ($share->story) {
			ShareStory::None => null,
			ShareStory::All => 'všechny příběhy',
			ShareStory::Main => $this->stories->main()->title ?? 'hlavní příběh (už není)',
			ShareStory::Line => $line->title ?? 'příběh rodu ' . ($share->storyLine ?? '') . ' (už není)',
		};

		if ($share->ancestorsRoot !== null) {
			$root = $this->repository->person($share->ancestorsRoot);
			$depth = $share->ancestorsDepth;
			$parts[] = 'předci: ' . ($root->name ?? $share->ancestorsRoot . ' (už není)')
				. ($depth !== null ? ' (' . $this->view->plural($depth, 'generace', 'generace', 'generací') . ')' : '')
				. ($share->hideLiving ? ', bez údajů žijících' : '');
		}

		return implode(' · ', array_filter($parts, static fn (?string $part): bool => $part !== null));
	}

	/**
	 * A change of the links only from a page of this website. SameSite=Lax already keeps the login cookie out of
	 * other websites' forms, but not out of those of sibling subdomains ("same-site"); browsers also say where a
	 * request comes from (Sec-Fetch-Site), older ones do not.
	 */
	private function checkSameSite(ServerRequestInterface $request): void
	{
		if (in_array($request->getHeaderLine('Sec-Fetch-Site'), ['cross-site', 'same-site'], true)) {
			throw new NotFoundException();
		}
	}

	/** @param callable(): void $change */
	private function write(callable $change, string $redirect): ResponseInterface
	{
		try {
			$change();
		} catch (ShareStoreException $e) {
			$this->logger->error('Share links: ' . $e->getMessage(), ['exception' => $e]);

			return $this->error(
				'Odkazy nejde uložit',
				'Web nemůže zapisovat do složky sdílených odkazů (SITE_SHARE_DIR). Podrobnosti jsou v logu.',
				500,
			);
		}

		return new RedirectResponse($redirect, 303);
	}

	private function error(string $title, string $message, int $status): ResponseInterface
	{
		return $this->view->page('error', ['title' => $title, 'message' => $message, 'back' => '/sdileni'], $status);
	}
}
