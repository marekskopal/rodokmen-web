<?php

declare(strict_types=1);

namespace Rodokmen\Site\Controller;

use MarekSkopal\Router\Attribute\RouteGet;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Rodokmen\Site\Auth\Auth;
use Rodokmen\Site\News\News;
use Rodokmen\Site\View\View;

/** What the research added since the earlier uploads of the data. */
final readonly class NewsController
{
	public function __construct(private News $news, private Auth $auth, private View $view)
	{
	}

	#[RouteGet('/novinky')]
	public function news(ServerRequestInterface $request): ResponseInterface
	{
		$summaries = $this->news->summaries();
		$response = $this->view->page('news', [
			'title' => 'Novinky',
			'nav' => 'news',
			'summaries' => $summaries,
			'seen' => $this->news->seen($request),
		]);

		$newest = $this->news->entries()[0]->id ?? null;
		if ($newest === null) {
			return $response;
		}

		// The page shows everything: on the next visit only newer entries are new.
		$cookie = News::CookieName . '=' . $newest
			. '; Path=/; SameSite=Lax; HttpOnly'
			. '; Expires=' . gmdate('D, d M Y H:i:s', time() + 365 * 86400) . ' GMT'
			. ($this->auth->isHttps($request) ? '; Secure' : '');

		return $response->withAddedHeader('Set-Cookie', $cookie);
	}
}
