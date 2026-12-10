<?php
/** @var Rodokmen\Site\View\View $v */
/** @var Rodokmen\Site\View\Statistics\StatisticsCharts $charts */
/** @var list<Rodokmen\Site\View\Statistics\GenerationCompleteness> $completeness */
/** @var list<Rodokmen\Site\View\Statistics\Distribution> $lifespans */
/** @var list<Rodokmen\Site\View\Statistics\SexDistributions> $marriageAges */
/** @var list<Rodokmen\Site\View\Statistics\Count> $childrenCounts */
/** @var list<Rodokmen\Site\View\Statistics\NameCentury> $names */
/** @var list<Rodokmen\Site\View\Statistics\Count> $trades */
use Rodokmen\Site\Data\Model\Evidence;
use Rodokmen\Site\View\Statistics\StatisticsCharts;

$known = array_sum(array_map(static fn ($g) => $g->known(), $completeness));
$slots = array_sum(array_map(static fn ($g) => $g->slots, $completeness));
$deepest = $completeness !== [] ? $completeness[count($completeness) - 1]->gen : 0;
$nameList = static fn (array $counts): string => implode(', ', array_map(static fn ($c) => $c->n > 1 ? $c->label . ' (' . $c->n . ')' : $c->label, $counts));
$empty = $completeness === [] && $lifespans === [] && $marriageAges === [] && $childrenCounts === [] && $names === [] && $trades === [];
?>
<header class="page-head">
    <p class="eyebrow">Přehled</p>
    <h1>Statistiky rodu</h1>
    <p class="lead">Co o předcích prozrazují čísla: jak dlouho žili, kdy se brali, kolik měli dětí, jak se jmenovali a čím se živili. A kde v rodokmenu ještě zbývají mezery.</p>
</header>

<?php if ($empty): ?>
    <p class="muted">Zatím tu nic není – statistiky se objeví, až budou v rodokmenu předci s daty.</p>
<?php endif ?>

<?php if ($completeness !== []): ?>
<section class="section stats-section" id="uplnost" aria-labelledby="uplnost-title">
    <h2 class="section-title" id="uplnost-title">Úplnost výzkumu</h2>
    <p>Každý má 2 rodiče, 4 prarodiče, 8 praprarodičů… V <?= $v->e($v->plural($deepest, 'generaci', 'generacích', 'generacích')) ?> je to <?= $v->e($v->plural($slots, 'místo', 'místa', 'míst')) ?>, známe <?= $v->e($v->plural($known, 'předka', 'předky', 'předků')) ?> (<?= $slots > 0 ? (int) round($known / $slots * 100) : 0 ?>&nbsp;%).</p>
    <div class="chart-wrap"><?= $charts->completeness($completeness, 'Úplnost výzkumu po generacích') ?></div>
    <p class="legend chart-legend">
        <?php foreach (Evidence::cases() as $evidence): ?>
            <span><span class="chart-key chart-st-<?= $evidence->value ?>"></span><?= $v->e(StatisticsCharts::evidence($evidence)) ?></span>
        <?php endforeach ?>
        <span><span class="chart-key chart-st-missing"></span>zatím nenalezeno</span>
    </p>
</section>
<?php endif ?>

<?php if ($lifespans !== []): ?>
<section class="section stats-section" id="delka-zivota" aria-labelledby="delka-zivota-title">
    <h2 class="section-title" id="delka-zivota-title">Délka života</h2>
    <p>Věk při úmrtí podle století narození. Svislá čárka je medián (polovina předků zemřela mladší), obdélník ukazuje prostřední polovinu, vousy nejkratší a nejdelší život. Předci se dožili aspoň dospělosti (jinak by neměli děti), proto tu chybí vysoká dětská úmrtnost.</p>
    <div class="chart-wrap"><?= $charts->boxPlot($lifespans, 'Věk při úmrtí podle století narození') ?></div>
</section>
<?php endif ?>

<?php if ($marriageAges !== []): ?>
<section class="section stats-section" id="snatky" aria-labelledby="snatky-title">
    <h2 class="section-title" id="snatky-title">Věk při sňatku</h2>
    <p>Věk při prvním sňatku podle století narození, zvlášť muži a ženy.</p>
    <div class="chart-wrap"><?= $charts->pairedBoxPlot($marriageAges, 'Věk při prvním sňatku, muži a ženy') ?></div>
    <p class="legend chart-legend">
        <span><span class="chart-key chart-sx-m"></span>muži</span>
        <span><span class="chart-key chart-sx-f"></span>ženy</span>
    </p>
</section>
<?php endif ?>

<?php if ($childrenCounts !== []): ?>
<section class="section stats-section" id="deti" aria-labelledby="deti-title">
    <h2 class="section-title" id="deti-title">Počet dětí v rodině</h2>
    <p>Kolik rodin předků mělo kolik známých dětí – počítá se předek a jeho sourozenci, které se podařilo najít, takže skutečné rodiny bývaly větší.</p>
    <div class="chart-wrap"><?= $charts->bars($childrenCounts, 'Počet rodin podle počtu známých dětí') ?></div>
</section>
<?php endif ?>

<?php if ($names !== []): ?>
<section class="section stats-section" id="jmena" aria-labelledby="jmena-title">
    <h2 class="section-title" id="jmena-title">Nejčastější jména</h2>
    <div class="table-wrap">
        <table class="people stats-names">
            <thead><tr><th>Narození</th><th>Muži</th><th>Ženy</th></tr></thead>
            <tbody>
            <?php foreach ($names as $row): ?>
                <tr><td class="nowrap"><?= $v->e($row->label) ?></td><td><?= $v->e($nameList($row->men)) ?></td><td><?= $v->e($nameList($row->women)) ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif ?>

<?php if ($trades !== []): ?>
<section class="section stats-section" id="remesla" aria-labelledby="remesla-title">
    <h2 class="section-title" id="remesla-title">Řemesla a stavy</h2>
    <p>Čím se předci živili, jak to stojí v jejich údajích – každý předek se u řemesla počítá jednou.</p>
    <div class="chart-wrap"><?= $charts->bars($trades, 'Nejčastější řemesla a stavy') ?></div>
</section>
<?php endif ?>
