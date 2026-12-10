<?php

declare(strict_types=1);

namespace Rodokmen\Site\View\Statistics;

use Rodokmen\Site\Data\Model\Evidence;
use const ENT_QUOTES;
use const ENT_SUBSTITUTE;
use const ENT_XML1;

/**
 * Charts of the statistics page as inline SVG, without a chart library (the CSP allows no outside scripts). Colours
 * come only from CSS classes (`chart-*`; `chart-st-*` and `chart-sx-*`, as the person cards already use `st-*`), so
 * the charts follow the light, dark and print themes.
 * Every chart is a row per item: a label on the left, the plot in the middle, a number on the right.
 */
final readonly class StatisticsCharts
{
	private const Width = 640;

	private const LabelWidth = 112;

	private const ValueWidth = 76;

	private const Row = 26;

	/** Height of a men/women pair of boxes in the age charts. */
	private const PairRow = 18;

	private const Top = 8;

	/** Room for the axis with ticks under a box plot. */
	private const Axis = 26;

	/** Ages of a box plot are drawn from 0 to the next multiple of this above the oldest. */
	private const AgeStep = 10;

	/**
	 * Box plot of ages, a row per distribution.
	 *
	 * @param list<Distribution> $rows
	 */
	public function boxPlot(array $rows, string $title): string
	{
		return $this->boxes(array_map(static fn (Distribution $d): array => [$d->label, [[$d, 'chart-sx-all']]], $rows), $title, self::Row);
	}

	/**
	 * Box plot of ages of men and women, a pair of boxes per century.
	 *
	 * @param list<SexDistributions> $rows
	 */
	public function pairedBoxPlot(array $rows, string $title): string
	{
		return $this->boxes(
			array_map(static fn (SexDistributions $d): array => [$d->label, [[$d->men, 'chart-sx-m'], [$d->women, 'chart-sx-f']]], $rows),
			$title,
			2 * self::PairRow + 6,
		);
	}

	/**
	 * Horizontal bars, a row per count.
	 *
	 * @param list<Count> $rows
	 */
	public function bars(array $rows, string $title): string
	{
		if ($rows === []) {
			return '';
		}

		$max = max(1, ...array_map(static fn (Count $c): int => $c->n, $rows));
		$plot = $this->plotWidth();
		$body = '';
		foreach ($rows as $i => $row) {
			$y = self::Top + $i * self::Row;
			$width = $row->n / $max * $plot;
			$body .= sprintf(
				'<g><title>%s: %d</title>%s<rect class="chart-bar" x="%d" y="%d" width="%s" height="%d" rx="3"/>%s</g>',
				self::e($row->label),
				$row->n,
				$this->label($row->label, $y + self::Row / 2),
				self::LabelWidth,
				$y + 5,
				self::number($width),
				self::Row - 10,
				$this->value((string) $row->n, $y + self::Row / 2),
			);
		}

		return $this->svg($title, self::Top * 2 + count($rows) * self::Row, $body);
	}

	/**
	 * A bar per generation split by how the ancestors are documented, the empty slots last; "known of 2^n" on the
	 * right.
	 *
	 * @param list<GenerationCompleteness> $rows
	 */
	public function completeness(array $rows, string $title): string
	{
		if ($rows === []) {
			return '';
		}

		$plot = $this->plotWidth();
		$body = '';
		foreach ($rows as $i => $row) {
			$y = self::Top + $i * self::Row;
			$x = (float) self::LabelWidth;
			$parts = [];
			foreach ($row->byEvidence as $evidence => $n) {
				$parts[] = ['chart-st-' . $evidence, $n, self::evidence(Evidence::from($evidence))];
			}
			$parts[] = ['chart-st-missing', $row->missing(), 'zatím nenalezeno'];

			$segments = '';
			foreach ($parts as [$class, $n, $description]) {
				if ($n === 0) {
					continue;
				}

				$width = min($n / $row->slots * $plot, self::LabelWidth + $plot - $x);
				$segments .= sprintf(
					'<rect class="%s" x="%s" y="%d" width="%s" height="%d"><title>%s: %d</title></rect>',
					$class,
					self::number($x),
					$y + 4,
					self::number($width),
					self::Row - 8,
					self::e($description),
					$n,
				);
				$x += $width;
			}

			$body .= sprintf(
				'<g><title>%d. generace: %d z %d předků (%d %%)</title>%s%s%s</g>',
				$row->gen,
				$row->known(),
				$row->slots,
				(int) round($row->share() * 100),
				$this->label($row->gen . '. generace', $y + self::Row / 2),
				$segments,
				$this->value($row->known() . ' z ' . $row->slots, $y + self::Row / 2),
			);
		}

		return $this->svg($title, self::Top * 2 + count($rows) * self::Row, $body);
	}

	/**
	 * Rows of boxes with a common age axis under them.
	 *
	 * @param list<array{string, list<array{Distribution|null, string}>}> $rows label and the boxes of the row with their class
	 */
	private function boxes(array $rows, string $title, int $rowHeight): string
	{
		$all = array_merge(...array_map(static fn (array $row): array => array_column($row[1], 0), $rows));
		$present = array_values(array_filter($all, static fn (?Distribution $d): bool => $d !== null));
		if ($present === []) {
			return '';
		}

		$top = (int) (ceil(max(array_map(static fn (Distribution $d): float => $d->max, $present)) / self::AgeStep) * self::AgeStep);
		$scale = fn (float $age): float => self::LabelWidth + $age / max(1, $top) * $this->plotWidth();
		$body = '';
		foreach ($rows as $i => [$label, $boxes]) {
			$y = self::Top + $i * $rowHeight;
			$body .= '<g>' . $this->label($label, $y + $rowHeight / 2);
			$boxHeight = (int) (($rowHeight - 6) / count($boxes));
			foreach ($boxes as $j => [$distribution, $class]) {
				if ($distribution !== null) {
					$body .= $this->box($distribution, $class, $y + 3 + $j * $boxHeight, $boxHeight, $scale);
				}
			}

			$counts = array_map(static fn (array $box): string => (string) ($box[0]->n ?? 0), $boxes);
			$body .= $this->value('n = ' . implode(' / ', $counts), $y + $rowHeight / 2) . '</g>';
		}

		$axisY = self::Top + count($rows) * $rowHeight + 4;
		$body .= sprintf(
			'<line class="chart-axis" x1="%d" y1="%d" x2="%d" y2="%d"/>',
			self::LabelWidth,
			$axisY,
			self::LabelWidth + $this->plotWidth(),
			$axisY,
		);
		// Fewer ticks for a long axis, but always one at its end.
		$step = $top > 100 && $top % (2 * self::AgeStep) === 0 ? 2 * self::AgeStep : self::AgeStep;
		for ($age = 0; $age <= $top; $age += $step) {
			$x = self::number($scale($age));
			$body .= sprintf(
				'<line class="chart-axis" x1="%s" y1="%d" x2="%s" y2="%d"/><text class="chart-tick" x="%s" y="%d" text-anchor="middle">%d</text>',
				$x,
				$axisY,
				$x,
				$axisY + 4,
				$x,
				$axisY + 17,
				$age,
			);
		}

		return $this->svg($title, $axisY + self::Axis - 4, $body);
	}

	/** @param callable(float): float $scale */
	private function box(Distribution $d, string $class, int $y, int $height, callable $scale): string
	{
		$middle = $y + $height / 2;

		return sprintf(
			'<g class="chart-box %s"><title>%s</title>'
			. '<line class="chart-whisker" x1="%s" y1="%s" x2="%s" y2="%s"/>'
			. '<rect x="%s" y="%d" width="%s" height="%d" rx="2"/>'
			. '<line class="chart-median" x1="%s" y1="%d" x2="%s" y2="%d"/></g>',
			$class,
			self::e(sprintf(
				'medián %s let, polovina mezi %s a %s, nejméně %s, nejvíc %s (%d)',
				self::age($d->median),
				self::age($d->q1),
				self::age($d->q3),
				self::age($d->min),
				self::age($d->max),
				$d->n,
			)),
			self::number($scale($d->min)),
			self::number($middle),
			self::number($scale($d->max)),
			self::number($middle),
			self::number($scale($d->q1)),
			$y + 1,
			self::number(max(1.5, $scale($d->q3) - $scale($d->q1))),
			$height - 2,
			self::number($scale($d->median)),
			$y,
			self::number($scale($d->median)),
			$y + $height,
		);
	}

	/** What a part of the completeness bar means, also for its legend. */
	public static function evidence(Evidence $evidence): string
	{
		return $evidence === Evidence::Unknown ? 'neznámá totožnost' : $evidence->description();
	}

	private function svg(string $title, int $height, string $body): string
	{
		return sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" class="chart" viewBox="0 0 %d %d" width="%d" height="%d" role="img"><title>%s</title>%s</svg>',
			self::Width,
			$height,
			self::Width,
			$height,
			self::e($title),
			$body,
		);
	}

	private function label(string $text, float $y): string
	{
		return sprintf(
			'<text class="chart-label" x="%d" y="%s" text-anchor="end" dominant-baseline="central">%s</text>',
			self::LabelWidth - 8,
			self::number($y),
			self::e($text),
		);
	}

	private function value(string $text, float $y): string
	{
		return sprintf(
			'<text class="chart-value" x="%d" y="%s" dominant-baseline="central">%s</text>',
			self::Width - self::ValueWidth + 8,
			self::number($y),
			self::e($text),
		);
	}

	private function plotWidth(): int
	{
		return self::Width - self::LabelWidth - self::ValueWidth;
	}

	private static function number(float $value): string
	{
		return rtrim(rtrim(sprintf('%.1f', $value), '0'), '.');
	}

	/** An age for people: whole years, a half for a median between two ("62,5"). */
	private static function age(float $value): string
	{
		return str_replace('.', ',', self::number(round($value * 2) / 2));
	}

	private static function e(string $text): string
	{
		return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_XML1, 'UTF-8');
	}
}
