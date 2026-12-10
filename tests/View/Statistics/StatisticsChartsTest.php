<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Statistics;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\View\Statistics\Count;
use Rodokmen\Site\View\Statistics\Distribution;
use Rodokmen\Site\View\Statistics\GenerationCompleteness;
use Rodokmen\Site\View\Statistics\SexDistributions;
use Rodokmen\Site\View\Statistics\StatisticsCharts;
use SimpleXMLElement;

final class StatisticsChartsTest extends TestCase
{
	private StatisticsCharts $charts;

	protected function setUp(): void
	{
		$this->charts = new StatisticsCharts();
	}

	public function testNothingToDraw(): void
	{
		self::assertSame('', $this->charts->boxPlot([], 'x'));
		self::assertSame('', $this->charts->pairedBoxPlot([new SexDistributions('1800–1899', null, null)], 'x'));
		self::assertSame('', $this->charts->bars([], 'x'));
		self::assertSame('', $this->charts->completeness([], 'x'));
	}

	public function testBoxPlot(): void
	{
		$markup = $this->charts->boxPlot(
			[
				new Distribution('1700–1799', 4, 10.0, 17.5, 25.0, 32.5, 92.0), new Distribution(
					'1800–1899',
					1,
					60.0,
					60.0,
					60.0,
					60.0,
					60.0,
				)],
			'Věk při úmrtí',
		);
		$svg = $this->svg($markup);

		self::assertSame('Věk při úmrtí', (string) $svg->title);
		self::assertSame('img', (string) $svg['role']);
		self::assertCount(2, $this->nodes($svg, '//s:g[contains(@class, "chart-box")]'));
		self::assertSame(['1700–1799', '1800–1899'], $this->texts($svg, 'chart-label'));
		self::assertSame(['n = 4', 'n = 1'], $this->texts($svg, 'chart-value'));
		// The axis runs from 0 to the next ten above the oldest.
		self::assertSame(['0', '10', '20', '30', '40', '50', '60', '70', '80', '90', '100'], $this->texts($svg, 'chart-tick'));
		self::assertStringContainsString('medián 25 let, polovina mezi 17,5 a 32,5, nejméně 10, nejvíc 92 (4)', $markup);
	}

	public function testPairedBoxPlotLeavesOutAMissingSex(): void
	{
		$men = new Distribution('1800–1899', 3, 20.0, 24.0, 26.0, 28.0, 35.0);
		$svg = $this->svg($this->charts->pairedBoxPlot([new SexDistributions('1800–1899', $men, null)], 'Sňatky'));

		self::assertCount(1, $this->nodes($svg, '//s:g[contains(@class, "chart-sx-m")]'));
		self::assertCount(0, $this->nodes($svg, '//s:g[contains(@class, "chart-sx-f")]'));
		self::assertSame(['n = 3 / 0'], $this->texts($svg, 'chart-value'));
	}

	public function testBarsAreEscaped(): void
	{
		$svg = $this->svg($this->charts->bars([new Count('kovář <b>', 4), new Count('rolník & syn', 2)], 'Řemesla'));

		self::assertSame(['kovář <b>', 'rolník & syn'], $this->texts($svg, 'chart-label'));
		self::assertSame(['4', '2'], $this->texts($svg, 'chart-value'));
		$widths = array_map(
			static fn (SimpleXMLElement $r): float => (float) $r['width'],
			$this->nodes($svg, '//s:rect[@class="chart-bar"]'),
		);
		self::assertEqualsWithDelta($widths[0] / 2, $widths[1], .1, 'bars in proportion');
	}

	public function testCompleteness(): void
	{
		$markup = $this->charts->completeness(
			[new GenerationCompleteness(2, 4, ['doc' => 1, 'prob' => 0, 'fam' => 1, 'mh' => 0, 'unk' => 1])],
			'Úplnost',
		);
		$svg = $this->svg($markup);

		$classes = array_map(static fn (SimpleXMLElement $r): string => (string) $r['class'], $this->nodes($svg, '//s:g/s:rect'));
		self::assertSame(['chart-st-doc', 'chart-st-fam', 'chart-st-unk', 'chart-st-missing'], $classes);
		self::assertSame(['2. generace'], $this->texts($svg, 'chart-label'));
		self::assertSame(['2 z 4'], $this->texts($svg, 'chart-value'));
		self::assertStringContainsString('2. generace: 2 z 4 předků (50 %)', $markup);
		self::assertStringContainsString('neznámá totožnost: 1', $markup);
	}

	private function svg(string $markup): SimpleXMLElement
	{
		$svg = new SimpleXMLElement($markup);
		$svg->registerXPathNamespace('s', 'http://www.w3.org/2000/svg');

		return $svg;
	}

	/** @return list<SimpleXMLElement> */
	private function nodes(SimpleXMLElement $svg, string $query): array
	{
		$nodes = $svg->xpath($query);

		return is_array($nodes) ? array_values($nodes) : [];
	}

	/** @return list<string> */
	private function texts(SimpleXMLElement $svg, string $class): array
	{
		return array_map(static fn (SimpleXMLElement $t): string => (string) $t, $this->nodes($svg, '//s:text[@class="' . $class . '"]'));
	}
}
