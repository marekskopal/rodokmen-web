<?php
/** @var Rodokmen\Site\View\View $v */
/** @var Rodokmen\Site\Data\Repository $repo */
/** @var Rodokmen\Site\Data\Model\Person $person */
/** @var int $count */
/** @var Rodokmen\Site\Data\Model\Person $home */

/** @var non-empty-list<array<int, string>> $generations the known places, Repository::ancestorPlaces() */
$repeats = Rodokmen\Site\View\AncestorRepeats::of($generations);

/**
 * Renders the ancestor at place $i of generation $g and, recursively, their known parents. Unknown parents are left
 * out to keep the tree compact; an ancestor met again (pedigree collapse) has their ancestors only at the first place.
 */
$node = static function (int $g, int $i) use (&$node, $v, $repo, $generations, $repeats): string {
    $p = $repo->person($generations[$g][$i] ?? null);
    if ($p === null) {
        return '';
    }

    $parents = [];
    foreach ([2 * $i, 2 * $i + 1] as $parent) {
        if (($generations[$g + 1][$parent] ?? null) !== null && $repeats->drawn($g + 1, $parent)) {
            $parents[] = $parent;
        }
    }

    $mark = $repeats->mark($g, $i);
    $html = '<li class="ft-node' . ($parents !== [] ? ' ft-has' : '') . '">';
    $html .= '<div class="ft-card st-' . $p->st->value . ' ft-' . ($p->isFemale() ? 'f' : 'm') . '" style="--c:' . $v->e($repo->lineColor($p->line)) . '">';
    $html .= '<a href="' . $v->e($v->personUrl($p->slug)) . '" class="ft-name" title="' . $v->e($p->name) . '">' . $v->e($p->name) . '</a>';
    $html .= '<span class="ft-years">' . $v->statusMark($p->st) . $v->e($v->years($p)) . '</span>';
    if ($mark !== null) {
        $title = 'Ve stromu vícekrát' . ($repeats->isRepeat($g, $i) ? ' – předci jsou u prvního výskytu' : '');
        $html .= '<span class="rep-mark" title="' . $v->e($title) . '">' . $mark . '</span>';
    }
    if ($parents !== []) {
        $html .= '<button type="button" class="ft-toggle" aria-expanded="true" title="Sbalit / rozbalit předky"></button>';
    }
    $html .= '</div>';

    if ($parents !== []) {
        $html .= '<ul>';
        foreach ($parents as $parent) {
            $html .= $node($g + 1, $parent);
        }
        $html .= '</ul>';
    }

    return $html . '</li>';
};
?>
<div class="explorer-head">
    <div>
        <p class="eyebrow"><a href="<?= $v->e($v->explorerUrl($person->slug)) ?>">Prohlížeč předků</a></p>
        <h1>Celý strom předků <span class="muted thin"><?= $v->e($person->name) ?></span></h1>
        <p class="muted"><?= $v->e($v->plural($count, 'známý předek', 'známí předci', 'známých předků')) ?>. Strom roste zleva doprava: vlevo <?= $v->e($person->name) ?>, vpravo nejstarší generace. Otec je vždy na stejném řádku jako dítě, matka pod ním.</p>
    </div>
    <div class="explorer-actions">
        <a class="btn" href="<?= $v->e($v->explorerUrl($person->slug)) ?>">Zpět na prohlížeč</a>
        <a class="btn" href="/vejir/<?= $v->e(rawurlencode($person->slug)) ?>">Vějíř předků</a>
        <?php if ($person->slug !== $home->slug): ?>
            <a class="btn btn-ghost" href="/strom/<?= $v->e(rawurlencode($home->slug)) ?>">Strom osoby <?= $v->e($home->name) ?></a>
        <?php endif ?>
    </div>
</div>

<div class="ft-toolbar" data-ft-toolbar>
    <button type="button" class="chip chip-btn" data-ft="expand">Rozbalit vše</button>
    <button type="button" class="chip chip-btn" data-ft="depth" data-depth="3">Jen 3 generace</button>
    <button type="button" class="chip chip-btn" data-ft="depth" data-depth="5">5 generací</button>
    <label class="ft-zoom">Velikost <input type="range" min="40" max="120" value="100" step="5" data-ft="zoom" aria-label="Velikost stromu"></label>
    <input type="search" class="filter-text ft-find" placeholder="Najít ve stromu…" data-ft="find" aria-label="Najít ve stromu">
</div>

<div class="ft-scroll" data-ft-scroll>
    <ul class="ft" data-ft-tree>
        <?= $node(0, 0) ?>
    </ul>
</div>

<aside class="legend">
    <?php foreach (Rodokmen\Site\Data\Model\Evidence::cases() as $evidence): ?><?php if ($evidence !== Rodokmen\Site\Data\Model\Evidence::Unknown): ?>
    <span><?= $v->statusMark($evidence) ?><?= $v->e($evidence->description()) ?></span>
    <?php endif ?><?php endforeach ?>
    <?php foreach ($repeats->notes($repo) as $number => $note): ?>
    <span><span class="rep-mark rep-mark-key"><?= $number ?></span><?= $v->e($note) ?></span>
    <?php endforeach ?>
    <?php if ($repeats->marked() !== []): ?>
    <span class="muted">Předci opakovaného předka jsou ve stromu jen u jeho prvního výskytu.</span>
    <?php endif ?>
    <span class="muted">Barva proužku = rod. Šipkou u osoby sbalíte její předky, kliknutím na jméno otevřete detail.</span>
</aside>
