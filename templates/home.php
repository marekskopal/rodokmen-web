<?php
/** @var Rodokmen\Site\View\View $v */
/** @var Rodokmen\Site\Data\Repository $repo */
/** @var Rodokmen\Site\Data\Model\Person $home */
/** @var list<Rodokmen\Site\View\LineSummary> $cards */
/** @var Rodokmen\Site\Data\Model\Story|null $story */
/** @var list<Rodokmen\Site\Data\Model\Story> $otherStories */
/** @var Rodokmen\Site\Data\Model\Stats $stats */
/** @var list<string> $stories */
/** @var Rodokmen\Site\Data\Model\Intro $intro */
/** @var list<array{name: string, lat: float, lon: float, colors: list<string>}> $mapPlaces */
/** @var Rodokmen\Site\News\NewsSummary|null $news */
/** @var int $newsSeen */
/** @var Rodokmen\Site\View\AnniversaryMonth|null $anniversaries */
$sides = [
    'Po otci' => array_values(array_filter($cards, static fn ($c) => $c->isPaternal())),
    'Po matce' => array_values(array_filter($cards, static fn ($c) => !$c->isPaternal())),
];
$showStories = $story !== null || $otherStories !== [] || $intro->hasText();
$photo = $intro->photo !== '' && $v->hasImage($intro->photo) ? $intro->photo : null;
$teaserTitle = $intro->heading !== '' ? $intro->heading : ($story->title ?? '');
$father = $repo->person($home->father);
$mother = $repo->person($home->mother);
?>
<section class="hero">
    <div class="hero-text">
        <p class="eyebrow">Rodinný rodokmen</p>
        <h1><?= $v->e($repo->title()) ?></h1>
        <p class="lead">
            <?= $stats->ancestors ?> předků v <?= $stats->generations ?> generacích,
            <?= $stats->documented ?> z nich doložených zápisem v matrice.
            Vše dohledané v digitalizovaných matrikách státních archivů.
        </p>
        <div class="hero-actions">
            <a class="btn btn-primary" href="<?= $v->e($v->explorerUrl($home->slug)) ?>">Procházet předky</a>
            <a class="btn" href="/generace">Všechny generace</a>
        </div>
    </div>
    <div class="hero-tree" aria-label="Výchozí osoba">
        <div class="mini-row"><?php $p = $father; $role = 'otec'; require __DIR__ . '/partials/person-card.php' ?><?php $p = $mother; $role = 'matka'; require __DIR__ . '/partials/person-card.php' ?></div>
        <div class="mini-link"></div>
        <div class="mini-row"><?php $p = $home; $role = 'výchozí osoba'; $size = 'pcard-focus'; require __DIR__ . '/partials/person-card.php'; $size = '' ?></div>
    </div>
</section>

<section class="stats">
    <div><strong><?= $stats->ancestors ?></strong><span>předků</span></div>
    <div><strong><?= $stats->documented ?></strong><span>doloženo matrikou</span></div>
    <div><strong><?= $stats->records ?></strong><span>zápisů z matrik</span></div>
    <div><strong><?= $stats->generations ?></strong><span>generací</span></div>
</section>
<p class="stats-more"><a href="/statistiky">Další statistiky rodu →</a></p>

<?php if ($news !== null): $newsPeople = $news->persons(); $newsUnseen = $news->entry->id > $newsSeen; ?>
<section class="section home-news<?= $newsUnseen ? ' news-unseen' : '' ?>" aria-labelledby="home-news-title">
    <h2 class="section-title" id="home-news-title">Nově zjištěno <?php if ($newsUnseen): ?><span class="badge badge-new">nové</span><?php endif ?></h2>
    <p class="news-phrases">
        <time datetime="<?= $v->e(date('Y-m-d', $news->entry->time)) ?>"><?= $v->e(date('j. n. Y', $news->entry->time)) ?></time>:
        <?= $v->e(implode(', ', $news->phrases())) ?>.
    </p>
    <?php if ($newsPeople !== []): ?>
        <p class="chips"><?php foreach (array_slice($newsPeople, 0, 8) as $person): ?><span class="chip"><?= $v->personLink($person->slug) ?> <span class="muted"><?= $v->e($person->y) ?></span></span><?php endforeach ?></p>
    <?php endif ?>
    <p><a href="/novinky">Všechny novinky →</a></p>
</section>
<?php endif ?>

<?php if ($anniversaries !== null): ?>
<section class="section home-anniversaries" aria-labelledby="home-anniversaries-title">
    <h2 class="section-title" id="home-anniversaries-title"><?php if ($anniversaries->anniversaries === []): ?>Výročí roku <?= $anniversaries->year ?><?php else: ?><?= $anniversaries->current ? 'Výročí tento měsíc' : 'Nejbližší výročí' ?> <span class="muted"><?= $v->e($anniversaries->name()) ?></span><?php endif ?></h2>
    <?php if ($anniversaries->anniversaries !== []): ?>
        <ul class="anniversaries">
            <?php foreach ($anniversaries->anniversaries as $anniversary): $event = $anniversary->event; ?>
                <li>
                    <span class="anniversary-date"><?= $v->e($event->date()) ?></span>
                    <span>před <strong><?= $anniversary->years ?> lety</strong> <?= $v->e($event->verb()) ?>
                        <?= $v->personLink($event->person->slug) ?><?php if ($event->partner !== null): ?> a <?= $v->personLink($event->partner->slug) ?><?php endif ?><?php if ($event->record !== null): ?>
                        <a class="muted" href="/zapis/<?= $v->e(rawurlencode($event->record->key)) ?>">zápis</a><?php endif ?></span>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
    <?php if ($anniversaries->yearOnly !== []): ?>
        <p class="anniversaries-year muted">Výročí roku <?= $anniversaries->year ?> (den neznáme):
            <?php foreach ($anniversaries->yearOnly as $i => $anniversary): $event = $anniversary->event; ?><?= $i > 0 ? '; ' : '' ?>před <?= $anniversary->years ?> lety <?= $v->e($event->verb()) ?> <?= $v->personLink($event->person->slug) ?><?php if ($event->partner !== null): ?> a <?= $v->personLink($event->partner->slug) ?><?php endif ?><?php endforeach ?>.
        </p>
    <?php endif ?>
</section>
<?php endif ?>

<?php foreach ($sides as $sideTitle => $sideCards): if ($sideCards === []) { continue; } ?>
<section class="section">
    <h2 class="section-title"><?= $v->e($sideTitle) ?></h2>
    <div class="lines">
        <?php foreach ($sideCards as $card): $line = $card->line; $lineUrl = '/rod/' . rawurlencode($line->slug); ?>
            <article class="line-card" style="--c: <?= $v->e($line->color) ?>">
                <header>
                    <h3><a href="<?= $v->e($lineUrl) ?>"><?= $v->e($line->name) ?></a></h3>
                    <span class="line-meta"><?= $v->e($v->plural($card->count, 'osoba', 'osoby', 'osob')) ?> · <?= $v->e($v->plural($card->generations, 'generace', 'generace', 'generací')) ?></span>
                </header>
                <p><?= $v->e($line->desc) ?></p>
                <?php if ($card->oldest !== null): ?>
                    <p class="line-oldest"><span class="muted">Nejvzdálenější známý předek:</span>
                        <a href="<?= $v->e($v->personUrl($card->oldest->slug)) ?>"><?= $v->e($card->oldest->name) ?></a>
                        <span class="muted"><?= $v->e($card->oldest->y) ?></span></p>
                <?php endif ?>
                <?php if ($card->places !== []): ?>
                    <p class="chips"><?php foreach (array_slice($card->places, 0, 5) as $place): ?><span class="chip"><?= $v->e($place) ?></span><?php endforeach ?></p>
                <?php endif ?>
                <footer>
                    <a href="<?= $v->e($lineUrl) ?>">O rodu →</a>
                    <?php if ($card->root !== null): ?>
                        <a href="<?= $v->e($v->explorerUrl($card->root->slug)) ?>" class="muted">předci</a>
                    <?php endif ?>
                </footer>
            </article>
        <?php endforeach ?>
    </div>
</section>
<?php endforeach ?>

<?php if ($showStories || $mapPlaces !== []): ?>
<section class="section home-feature<?= $showStories && $mapPlaces !== [] ? '' : ' home-feature-single' ?>">
    <?php if ($showStories): ?>
        <div class="home-stories">
            <?php if ($story !== null || $intro->hasText()): ?>
                <article class="story-teaser" style="--c: <?= $v->e($story->line->color ?? 'var(--accent)') ?>">
                    <?php if ($photo !== null): ?>
                        <figure class="story-teaser-photo">
                            <a href="<?= $v->e($story?->url() ?? $v->imageUrl($photo, true)) ?>"<?= $story === null ? ' data-lightbox' : '' ?>><img src="<?= $v->e($v->imageUrl($photo)) ?>"<?= $v->srcset($photo, '(max-width: 820px) 100vw, 640px') ?> alt="<?= $v->e($intro->photoCaption !== '' ? $intro->photoCaption : $teaserTitle) ?>"></a>
                            <?php if ($intro->photoCaption !== ''): ?><figcaption><?= $v->e($intro->photoCaption) ?></figcaption><?php endif ?>
                        </figure>
                    <?php endif ?>
                    <div class="story-teaser-body">
                        <?php if ($story !== null): ?>
                            <p class="eyebrow"><?= $story->line !== null ? 'Rod ' . $v->e($story->line->name) : 'Příběh rodu' ?></p>
                        <?php endif ?>
                        <?php if ($teaserTitle !== ''): ?><h2><?= $v->e($teaserTitle) ?></h2><?php endif ?>
                        <?php if ($intro->paragraphs !== []): ?>
                            <?php foreach ($intro->paragraphs as $paragraph): ?><p><?= $v->e($paragraph) ?></p><?php endforeach ?>
                        <?php elseif ($story !== null && $story->lead !== ''): ?>
                            <p><?= $v->e($story->lead) ?></p>
                        <?php endif ?>
                        <?php if ($story !== null): ?>
                            <a class="btn btn-primary" href="<?= $v->e($story->url()) ?>"><?= $v->e($v->storyButton($story)) ?> →</a>
                        <?php endif ?>
                    </div>
                </article>
            <?php endif ?>
            <?php if ($otherStories !== []): ?>
                <h2 class="home-subtitle"><?= $story !== null ? 'Další příběhy rodů' : 'Příběhy rodů' ?></h2>
                <ul class="story-list">
                    <?php foreach ($otherStories as $other): ?>
                        <li style="--c: <?= $v->e($other->line->color ?? 'var(--accent)') ?>">
                            <a href="<?= $v->e($other->url()) ?>"><?= $v->e($other->title) ?></a>
                            <?php if ($other->lead !== ''): ?><span class="muted"><?= $v->e($other->lead) ?></span><?php endif ?>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </div>
    <?php endif ?>
    <?php if ($mapPlaces !== []): ?>
        <aside class="home-map" aria-labelledby="home-map-title">
            <h2 class="home-subtitle" id="home-map-title">Kde žili naši předci</h2>
            <div class="minimap home-minimap" data-map='<?= $v->json($mapPlaces) ?>' data-link="/mapa" data-fit="czech"></div>
            <p class="home-map-foot"><span class="muted"><?= $v->e($v->plural(count($mapPlaces), 'místo', 'místa', 'míst')) ?></span> <a href="/mapa">Celá mapa s osobami →</a></p>
        </aside>
    <?php endif ?>
</section>
<?php endif ?>

<?php if ($stories !== []): ?>
<section class="section">
    <h2 class="section-title">Zajímavosti z matrik</h2>
    <ul class="stories">
        <?php foreach ($stories as $storyTitle): ?>
            <li><a href="/zajimavosti#<?= $v->e(rawurlencode($storyTitle)) ?>"><?= $v->e($storyTitle) ?></a></li>
        <?php endforeach ?>
    </ul>
</section>
<?php endif ?>
