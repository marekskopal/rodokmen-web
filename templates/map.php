<?php
/** @var Rodokmen\Site\View\View $v */
/** @var list<array<string, mixed>> $places */
/** @var list<array<string, mixed>> $migrations */
/** @var array{int, int}|null $range */
/** @var array<string, array<string, mixed>> $lines */
?>
<header class="page-head">
    <p class="eyebrow">Odkud pocházíme</p>
    <h1>Mapa</h1>
    <p class="lead">Obce, kde předci žili. Barva odpovídá rodu, kliknutím na místo uvidíte, kdo tam žil.</p>
</header>
<?php if ($range !== null): ?>
    <div class="map-time" data-map-time>
        <div class="chips" role="group" aria-label="Období">
            <button type="button" class="chip chip-btn on" data-map-step="0" aria-pressed="true">Vše</button>
            <button type="button" class="chip chip-btn" data-map-step="100" aria-pressed="false">Století</button>
            <button type="button" class="chip chip-btn" data-map-step="10" aria-pressed="false">Desetiletí</button>
        </div>
        <label class="map-year" hidden>
            <span class="sr-only">Období od roku</span>
            <input type="range" data-map-year min="<?= $range[0] ?>" max="<?= $range[1] ?>" step="100" value="<?= $range[0] ?>">
            <output data-map-label></output>
        </label>
        <?php if ($migrations !== []): ?>
            <label class="map-migrations"><input type="checkbox" data-map-migrations> Ukázat migrace</label>
        <?php endif ?>
    </div>
<?php endif ?>
<div class="map-layout">
    <div id="map" class="map" data-places='<?= $v->json($places) ?>' data-migrations='<?= $v->json($migrations) ?>'></div>
    <aside class="map-list">
        <p class="muted" data-map-empty hidden>V tomto období nemáme žádné místo.</p>
        <?php
        $sorted = $places;
        usort($sorted, static fn ($a, $b) => strcoll($a['name'], $b['name']));
        foreach ($sorted as $place): ?>
            <details class="place" id="<?= $v->e(rawurlencode($place['name'])) ?>" data-place="<?= $v->e($place['name']) ?>" data-ev="<?= $v->e(implode(' ', $place['ev'])) ?>">
                <summary>
                    <?php foreach ($place['groups'] as $g): ?><span class="dot" style="--c: <?= $v->e($g['color']) ?>"></span><?php endforeach ?>
                    <?= $v->e($place['name']) ?>
                    <?php if ($place['years'] !== []): ?><span class="muted thin"><?= $v->e(implode('–', array_unique($place['years']))) ?></span><?php endif ?>
                </summary>
                <ul>
                    <?php foreach ($place['groups'] as $g): foreach ($g['people'] as $p): ?>
                        <li data-ev="<?= $v->e(implode(' ', $p['ev'])) ?>"><a href="<?= $v->e($p['url']) ?>"><?= $v->e($p['name']) ?></a> <span class="muted"><?= $v->e($p['y']) ?></span></li>
                    <?php endforeach; endforeach ?>
                </ul>
            </details>
        <?php endforeach ?>
    </aside>
</div>
