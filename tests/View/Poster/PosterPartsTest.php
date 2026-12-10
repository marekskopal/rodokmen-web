<?php

declare(strict_types=1);

namespace Rodokmen\Site\Tests\View\Poster;

use PHPUnit\Framework\TestCase;
use Rodokmen\Site\View\Poster\PaintedCorners;
use Rodokmen\Site\View\Poster\PosterLayout;
use Rodokmen\Site\View\Poster\PosterOptions;
use Rodokmen\Site\View\Poster\PosterParts;
use Rodokmen\Site\View\Poster\PosterPlacement;

final class PosterPartsTest extends TestCase
{
	public function testShowsEverythingWithoutTheFormsMarker(): void
	{
		$parts = PosterParts::fromQuery(['nadpis-zobrazit' => '1']);

		foreach ([$parts->heading(), $parts->person(), $parts->generations(), $parts->footer(), $parts->name(), $parts->date(), $parts->legend()] as $shown) {
			self::assertTrue($shown);
		}
		self::assertFalse($parts->headingRight(), 'the heading on the left');
		self::assertFalse($parts->footerLeft(), 'the footer on the right');
		self::assertSame([], $parts->query(), 'nothing to say in a link');
	}

	public function testTheFormTurnsOffWhatIsNotTicked(): void
	{
		$parts = PosterParts::fromQuery(['casti' => '1', 'nadpis-zobrazit' => '1', 'nadpis-generace' => '1', 'paticka-datum' => '1']);

		self::assertTrue($parts->heading());
		self::assertFalse($parts->person());
		self::assertTrue($parts->generations());
		self::assertFalse($parts->footer());
		self::assertFalse($parts->date(), 'only with the footer');
		self::assertTrue($parts->ticked('paticka-datum'), 'but the box stays ticked for when the footer comes back');
		self::assertFalse($parts->ticked('paticka-legenda'));
		self::assertSame(
			['casti' => '1', 'nadpis-zobrazit' => 'vlevo', 'paticka-zobrazit' => 'vypnuto', 'nadpis-generace' => '1', 'paticka-datum' => '1'],
			$parts->query(),
			'an old link with checkboxes keeps working',
		);
	}

	public function testPlacesTheHeadingAndTheFooter(): void
	{
		$parts = PosterParts::fromQuery(
			['casti' => '1', 'nadpis-zobrazit' => 'vpravo', 'paticka-zobrazit' => 'vlevo', 'nadpis-osoba' => '1'],
		);

		self::assertTrue($parts->heading());
		self::assertTrue($parts->headingRight());
		self::assertTrue($parts->person());
		self::assertFalse($parts->generations());
		self::assertTrue($parts->footer());
		self::assertTrue($parts->footerLeft());
		self::assertSame(PosterPlacement::Right, $parts->place('nadpis-zobrazit'));
		self::assertSame(PosterPlacement::Left, $parts->place('paticka-zobrazit'));
		self::assertSame(
			['casti' => '1', 'nadpis-zobrazit' => 'vpravo', 'paticka-zobrazit' => 'vlevo', 'nadpis-osoba' => '1'],
			$parts->query(),
		);

		$off = PosterParts::fromQuery(
			['casti' => '1', 'nadpis-zobrazit' => 'vypnuto', 'paticka-zobrazit' => 'nesmysl', 'nadpis-osoba' => '1'],
		);
		self::assertFalse($off->heading());
		self::assertFalse($off->person(), 'only with the heading');
		self::assertTrue($off->ticked('nadpis-osoba'));
		self::assertSame(PosterPlacement::Right, $off->place('paticka-zobrazit'), 'an unknown place falls back to the default');
	}

	public function testTheHeadingBottomLeftLeavesTheFooterTheRightSide(): void
	{
		$parts = PosterParts::fromQuery(['casti' => '1', 'nadpis-zobrazit' => 'vlevo-dole', 'paticka-zobrazit' => 'vlevo']);

		self::assertTrue($parts->headingBottom());
		self::assertFalse($parts->headingRight());
		self::assertSame([PosterPlacement::Off, PosterPlacement::Right], $parts->places('paticka-zobrazit', PosterLayout::PaintedTree));
		self::assertSame(
			[PosterPlacement::Off, PosterPlacement::Left, PosterPlacement::Right, PosterPlacement::BottomLeft],
			$parts->places('nadpis-zobrazit', PosterLayout::PaintedTree),
		);

		$drawn = $parts->forLayout(PosterLayout::PaintedTree);
		self::assertTrue($drawn->headingBottom());
		self::assertFalse($drawn->footerLeft(), 'the footer goes right');
		self::assertSame(PosterPlacement::Right, $drawn->place('paticka-zobrazit'));

		foreach ([PosterLayout::HalfFan, PosterLayout::TreeRight] as $layout) {
			$top = $parts->forLayout($layout);
			self::assertSame(PosterPlacement::Left, $top->place('nadpis-zobrazit'), 'no corner bottom left: top left');
			self::assertTrue($top->footerLeft(), 'the footer may stay left then');
			self::assertNotContains(PosterPlacement::BottomLeft, $top->places('nadpis-zobrazit', $layout));
		}

		$footer = PosterParts::fromQuery(['casti' => '1', 'nadpis-zobrazit' => 'vlevo', 'paticka-zobrazit' => 'vlevo-dole']);
		self::assertSame(PosterPlacement::Right, $footer->place('paticka-zobrazit'), 'only the heading goes bottom left');
		self::assertNotContains(PosterPlacement::BottomLeft, $footer->places('paticka-zobrazit', PosterLayout::Fan));

		$options = PosterOptions::fromQuery(['casti' => '1', 'nadpis-zobrazit' => 'vlevo-dole', 'paticka-zobrazit' => 'vlevo'], 3);
		self::assertStringContainsString('nadpis-zobrazit=vlevo-dole&paticka-zobrazit=vpravo', $options->query(false));
	}

	public function testThePaintedTreeKeepsTheCornersOfTheParts(): void
	{
		$corners = static fn (string $heading, string $footer): PaintedCorners => PaintedCorners::of(
			PosterParts::fromQuery(['casti' => '1', 'nadpis-zobrazit' => $heading, 'paticka-zobrazit' => $footer]),
		);

		self::assertEquals(new PaintedCorners(false, true), $corners('vlevo', 'vpravo'));
		self::assertEquals(new PaintedCorners(true, false), $corners('vlevo', 'vlevo'));
		self::assertEquals(new PaintedCorners(true, true), $corners('vlevo-dole', 'vpravo'));
		self::assertEquals(new PaintedCorners(false, true), $corners('vlevo', 'vypnuto'), 'without the footer as before');
		self::assertEquals(new PaintedCorners(true, false), $corners('vlevo-dole', 'vypnuto'), 'no empty corner beside the heading');
	}

	public function testPartsGoWithTheHeading(): void
	{
		$parts = PosterParts::fromQuery(['casti' => '1', 'nadpis-osoba' => '1', 'nadpis-generace' => '1', 'paticka-zobrazit' => '1']);

		self::assertFalse($parts->heading());
		self::assertFalse($parts->person());
		self::assertFalse($parts->generations());
		self::assertTrue($parts->footer());
		self::assertFalse($parts->name());
	}

	public function testOptionsKeepThePartsInTheirQuery(): void
	{
		$options = PosterOptions::fromQuery(['casti' => '1', 'nadpis-zobrazit' => '1'], 3)->withDepth(2);

		self::assertFalse($options->parts->footer());
		self::assertStringEndsWith('&casti=1&nadpis-zobrazit=vlevo&paticka-zobrazit=vypnuto', $options->query(true));
		self::assertStringNotContainsString('casti', PosterOptions::fromQuery([], 3)->query(true));
	}
}
