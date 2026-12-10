<?php

declare(strict_types=1);

namespace Rodokmen\Site\Controller;

use MarekSkopal\Router\Attribute\RouteGet;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Rodokmen\Site\View\Statistics\MostCommon;
use Rodokmen\Site\View\Statistics\Statistics;
use Rodokmen\Site\View\Statistics\StatisticsCharts;
use Rodokmen\Site\View\View;

/** Statistics of the family: lifespans, marriages, children, names, trades and how complete the research is. */
final readonly class StatisticsController
{
	public function __construct(
		private Statistics $statistics,
		private MostCommon $mostCommon,
		private StatisticsCharts $charts,
		private View $view,
	) {
	}

	#[RouteGet('/statistiky')]
	public function statistics(ServerRequestInterface $request): ResponseInterface
	{
		return $this->view->page('statistics', [
			'title' => 'Statistiky rodu',
			'nav' => 'statistics',
			'charts' => $this->charts,
			'completeness' => $this->statistics->completeness(),
			'lifespans' => $this->statistics->lifespans(),
			'marriageAges' => $this->statistics->marriageAges(),
			'childrenCounts' => $this->statistics->childrenCounts(),
			'names' => $this->mostCommon->names(),
			'trades' => $this->mostCommon->trades(),
		]);
	}
}
